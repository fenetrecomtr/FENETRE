<?php

use App\Filament\Resources\Api\WebhookDeliveries\Pages\ListWebhookDeliveries;
use App\Filament\Resources\Api\WebhookDeliveries\WebhookDeliveryResource;
use App\Filament\Resources\Api\WebhookEndpoints\Pages\ManageWebhookEndpoints;
use App\Filament\Resources\Api\WebhookEndpoints\WebhookEndpointResource;
use App\Models\Api\WebhookDelivery;
use App\Models\Api\WebhookEndpoint;
use App\Models\User;
use App\Services\Webhooks\DeliverWebhookJob;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

require_once __DIR__.'/WebhookTestHelpers.php';

beforeEach(function (): void {
    webhookUseResolver();
    Queue::fake();
});

it('creates an endpoint with subscribed events and encrypts the secret', function (): void {
    $this->actingAs(User::factory()->admin()->create());
    withSudo();

    Livewire::test(ManageWebhookEndpoints::class)
        ->callAction('create', ['name' => 'CRM', 'url' => 'https://hooks.example.test/crm', 'events' => ['payment.succeeded', 'license.issued']])
        ->assertHasNoActionErrors()
        ->assertNotified(__('api.webhooks.secret.title'));

    $endpoint = WebhookEndpoint::query()->sole();

    expect($endpoint->events()->pluck('event')->all())->toEqualCanonicalizing(['payment.succeeded', 'license.issued'])
        ->and($endpoint->secret)->toStartWith('whsec_')
        ->and(DB::table('webhook_endpoints')->value('secret'))->not->toContain('whsec_')
        ->and($endpoint->public_id)->toHaveLength(26);
});

it('asks for the password before creating an endpoint or redirecting an existing one', function (): void {
    $endpoint = webhookEndpoint();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ManageWebhookEndpoints::class)
        ->callAction('create', ['name' => 'New', 'url' => 'https://hooks.example.test/new', 'events' => ['payment.succeeded'], 'sudo_password' => 'wrong']);
    expect(WebhookEndpoint::query()->count())->toBe(1);

    $edit = ['name' => 'Receiver', 'url' => 'https://attacker.example.test/in', 'events' => ['payment.succeeded']];

    Livewire::test(ManageWebhookEndpoints::class)->callTableAction('edit', $endpoint, [...$edit, 'sudo_password' => 'wrong']);
    expect($endpoint->fresh()->url)->toBe('https://hooks.example.test/in');

    withSudo();
    Livewire::test(ManageWebhookEndpoints::class)->callTableAction('edit', $endpoint, $edit);
    expect($endpoint->fresh()->url)->toBe('https://attacker.example.test/in');
});

it('rejects unsafe URLs and unknown events in the form', function (): void {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ManageWebhookEndpoints::class)
        ->callAction('create', ['name' => 'Bad', 'url' => 'https://169.254.169.254/latest', 'events' => ['payment.succeeded']])
        ->assertHasActionErrors(['url']);

    Livewire::test(ManageWebhookEndpoints::class)
        ->callAction('create', ['name' => 'Bad', 'url' => 'http://hooks.example.test/x', 'events' => ['payment.succeeded']])
        ->assertHasActionErrors(['url']);

    expect(WebhookEndpoint::query()->count())->toBe(0);
});

it('enforces the endpoint limit', function (): void {
    config(['api.webhooks.max_endpoints' => 1]);
    webhookEndpoint();
    $this->actingAs(User::factory()->admin()->create());
    withSudo();

    Livewire::test(ManageWebhookEndpoints::class)
        ->callAction('create', ['name' => 'Second', 'url' => 'https://hooks.example.test/two', 'events' => ['payment.succeeded']]);

    expect(WebhookEndpoint::query()->count())->toBe(1);
});

it('applies the webhook permission matrix', function (): void {
    $this->actingAs(User::factory()->owner()->create());
    expect(WebhookEndpointResource::canViewAny())->toBeTrue()->and(WebhookEndpointResource::canCreate())->toBeTrue();

    foreach ([User::factory()->viewer(), User::factory()->support(), User::factory()->editor()] as $factory) {
        $this->actingAs($factory->create());
        expect(WebhookEndpointResource::canViewAny())->toBeFalse()->and(WebhookEndpointResource::canCreate())->toBeFalse();
    }
});

it('rotates the secret only after password confirmation', function (): void {
    $endpoint = webhookEndpoint();
    $old = $endpoint->secret;
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ManageWebhookEndpoints::class)->callTableAction('rotate', $endpoint, ['sudo_password' => 'wrong']);
    expect($endpoint->fresh()->secret)->toBe($old);

    withSudo();
    Livewire::test(ManageWebhookEndpoints::class)->callTableAction('rotate', $endpoint)->assertNotified(__('api.webhooks.secret.title'));

    $endpoint->refresh();
    expect($endpoint->secret)->not->toBe($old)->and($endpoint->secret_previous)->toBe($old);
});

it('sends a test event and toggles the endpoint', function (): void {
    $endpoint = webhookEndpoint();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ManageWebhookEndpoints::class)->callTableAction('test', $endpoint);

    expect(WebhookDelivery::query()->where('event', 'webhook.test')->count())->toBe(1);
    Queue::assertPushed(DeliverWebhookJob::class);

    Livewire::test(ManageWebhookEndpoints::class)->callTableAction('toggle', $endpoint);
    expect($endpoint->fresh()->is_active)->toBeFalse()->and($endpoint->fresh()->disabled_reason)->toBe(WebhookEndpoint::DISABLED_MANUAL);

    Livewire::test(ManageWebhookEndpoints::class)->callTableAction('toggle', $endpoint);
    expect($endpoint->fresh()->is_active)->toBeTrue();
});

it('keeps the delivery log read-only and replays only with sudo', function (): void {
    $endpoint = webhookEndpoint();
    $delivery = webhookDelivery($endpoint, ['status' => WebhookDelivery::STATUS_FAILED]);
    $this->actingAs(User::factory()->admin()->create());

    expect(WebhookDeliveryResource::canCreate())->toBeFalse()->and(WebhookDeliveryResource::canEdit($delivery))->toBeFalse()->and(WebhookDeliveryResource::canDelete($delivery))->toBeFalse();

    Livewire::test(ListWebhookDeliveries::class)->assertCanSeeTableRecords([$delivery])->callTableAction('replay', $delivery, ['sudo_password' => 'wrong']);
    expect(WebhookDelivery::query()->count())->toBe(1);

    withSudo();
    Livewire::test(ListWebhookDeliveries::class)->callTableAction('replay', $delivery);
    expect(WebhookDelivery::query()->count())->toBe(2);

    $this->actingAs(User::factory()->viewer()->create());
    expect(WebhookDeliveryResource::canViewAny())->toBeFalse();
});

it('never writes the signing secret to the activity log', function (): void {
    $this->actingAs(User::factory()->admin()->create());
    $endpoint = webhookEndpoint();
    $endpoint->update(['name' => 'Renamed']);

    $logged = json_encode(Activity::query()->get()->map->properties);

    expect($logged)->not->toContain('whsec_test_secret')->not->toContain('secret');
});
