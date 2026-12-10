<?php

use App\Enums\Comms\NotificationEvent;
use App\Models\Api\WebhookDelivery;
use App\Models\Api\WebhookEndpoint;
use App\Models\User;
use App\Notifications\Comms\CatalogNotification;
use App\Services\Webhooks\DeliverWebhookJob;
use App\Services\Webhooks\EndpointDisabledNotifier;
use App\Services\Webhooks\WebhookDispatcher;
use App\Services\Webhooks\WebhookEventType;
use App\Services\Webhooks\WebhookRetention;
use App\Services\Webhooks\WebhookSigner;
use App\Services\Webhooks\WebhookUrlGuard;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

require_once __DIR__.'/WebhookTestHelpers.php';

beforeEach(function (): void {
    webhookUseResolver();
    Queue::fake();
});

/** İşi kuyruğu beklemeden doğrudan çalıştırır. */
function runDelivery(WebhookDelivery $delivery): void
{
    (new DeliverWebhookJob($delivery->getKey()))->handle(app(WebhookUrlGuard::class), app(WebhookSigner::class), app(EndpointDisabledNotifier::class));
}

it('delivers a signed payload and records success', function (): void {
    Http::fake(['hooks.example.test/*' => Http::response('ok', 200)]);
    $endpoint = webhookEndpoint(attributes: ['consecutive_failures' => 3]);
    $delivery = webhookDelivery($endpoint);

    runDelivery($delivery);

    Http::assertSent(function (Request $request) use ($delivery): bool {
        $header = $request->header(WebhookSigner::HEADER)[0] ?? '';

        return $request->url() === 'https://hooks.example.test/in'
            && $request->body() === $delivery->payload
            && $request->header('X-Webhook-Id')[0] === $delivery->public_id
            && $request->header('X-Webhook-Event')[0] === 'payment.succeeded'
            && $request->hasHeader('Content-Type', 'application/json')
            && (new WebhookSigner)->verify($header, $request->body(), 'whsec_test_secret');
    });

    $delivery->refresh();
    expect($delivery->status)->toBe(WebhookDelivery::STATUS_SUCCEEDED)
        ->and($delivery->attempt)->toBe(1)
        ->and($delivery->response_status)->toBe(200)
        ->and($delivery->delivered_at)->not->toBeNull()
        ->and($endpoint->fresh()->consecutive_failures)->toBe(0);
});

it('retries a 5xx response with the configured exponential backoff and gives up at the end', function (): void {
    Http::fake(['*' => Http::response('boom', 503)]);
    config(['api.webhooks.backoff_seconds' => [60, 300]]);
    $delivery = webhookDelivery(webhookEndpoint());

    runDelivery($delivery);

    expect($delivery->fresh()->status)->toBe(WebhookDelivery::STATUS_RETRYING)->and($delivery->fresh()->attempt)->toBe(1);
    Queue::assertPushed(DeliverWebhookJob::class, fn (DeliverWebhookJob $job): bool => $job->queue === WebhookDispatcher::QUEUE && $job->delay?->diffInSeconds(now(), true) > 55 && $job->delay->diffInSeconds(now(), true) <= 61);

    // Zamanı gelmemiş yeniden deneme çalışmaz; bekleme süresi dolunca çalışır.
    runDelivery($delivery->fresh());
    expect($delivery->fresh()->attempt)->toBe(1);

    $this->travel(61)->seconds();
    runDelivery($delivery->fresh());
    expect($delivery->fresh()->status)->toBe(WebhookDelivery::STATUS_RETRYING)->and($delivery->fresh()->attempt)->toBe(2);

    $this->travel(301)->seconds();
    runDelivery($delivery->fresh());
    $delivery->refresh();

    expect($delivery->status)->toBe(WebhookDelivery::STATUS_FAILED)
        ->and($delivery->attempt)->toBe(3)
        ->and($delivery->next_attempt_at)->toBeNull();
    Queue::assertPushed(DeliverWebhookJob::class, 2);
});

it('treats timeouts as failures without leaking the target URL into the stored error', function (): void {
    Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out for https://hooks.example.test/in?token=SECRET'));
    $delivery = webhookDelivery(webhookEndpoint());

    runDelivery($delivery);
    $delivery->refresh();

    expect($delivery->status)->toBe(WebhookDelivery::STATUS_RETRYING)
        ->and($delivery->error)->toContain('timed out')->not->toContain('SECRET')->not->toContain('hooks.example.test')
        ->and($delivery->response_status)->toBeNull();
});

it('does not follow redirects and counts them as failures', function (): void {
    Http::fake(['hooks.example.test/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/'])]);
    $delivery = webhookDelivery(webhookEndpoint());

    runDelivery($delivery);

    Http::assertSentCount(1);
    expect($delivery->fresh()->status)->toBe(WebhookDelivery::STATUS_RETRYING)->and($delivery->fresh()->response_status)->toBe(302);
});

it('truncates the stored response body to 2 KB', function (): void {
    Http::fake(['*' => Http::response(str_repeat('x', 5000), 200)]);
    $delivery = webhookDelivery(webhookEndpoint());

    runDelivery($delivery);

    expect(strlen((string) $delivery->fresh()->response_body))->toBe(2048);
});

it('disables the endpoint after 20 consecutive failures and notifies managers', function (): void {
    Http::fake(['*' => Http::response('', 500)]);
    Notification::fake();
    $manager = User::factory()->admin()->create();
    $viewer = User::factory()->viewer()->create();
    $endpoint = webhookEndpoint(attributes: ['consecutive_failures' => 19]);

    runDelivery(webhookDelivery($endpoint));
    $endpoint->refresh();

    expect($endpoint->is_active)->toBeFalse()
        ->and($endpoint->disabled_reason)->toBe(WebhookEndpoint::DISABLED_FAILURES)
        ->and($endpoint->statusKey())->toBe('auto_disabled');

    // Bildirim tek hattan (katalog olayı) gider: yöneticiler alır, izni olmayan kullanıcı almaz.
    Notification::assertSentTo($manager, CatalogNotification::class, fn (CatalogNotification $notification): bool => $notification->event === NotificationEvent::WebhookEndpointDisabled);
    Notification::assertNotSentTo($viewer, CatalogNotification::class);

    // Devre kesici açıkken kuyruktaki teslimat gönderilmez, vazgeçilir.
    $queued = webhookDelivery($endpoint);
    Http::fake();
    runDelivery($queued);
    expect($queued->fresh()->status)->toBe(WebhookDelivery::STATUS_ABANDONED);
    Http::assertNothingSent();
});

it('resets the failure counter after a successful delivery', function (): void {
    Http::fake(['*' => Http::sequence()->push('', 500)->push('ok', 200)]);
    $endpoint = webhookEndpoint();
    $first = webhookDelivery($endpoint);
    $second = webhookDelivery($endpoint);

    runDelivery($first);
    expect($endpoint->fresh()->consecutive_failures)->toBe(1);

    runDelivery($second);
    expect($endpoint->fresh()->consecutive_failures)->toBe(0);
});

it('blocks a destination that became private after registration and disables the endpoint', function (): void {
    webhookUseResolver(fn (string $host): array => ['10.0.0.5']);
    Http::fake();
    $endpoint = webhookEndpoint();
    $delivery = webhookDelivery($endpoint);

    runDelivery($delivery);

    Http::assertNothingSent();
    expect($delivery->fresh()->status)->toBe(WebhookDelivery::STATUS_ABANDONED)
        ->and($endpoint->fresh()->disabled_reason)->toBe(WebhookEndpoint::DISABLED_SSRF)
        ->and($endpoint->fresh()->is_active)->toBeFalse();
});

it('dispatches only to active endpoints subscribed to the event', function (): void {
    $subscribed = webhookEndpoint(['payment.succeeded', 'license.issued']);
    webhookEndpoint(['license.issued']);
    webhookEndpoint(['payment.succeeded'], ['is_active' => false]);

    $count = app(WebhookDispatcher::class)->dispatch(WebhookEventType::PaymentSucceeded, ['payment_id' => 'p1']);

    expect($count)->toBe(1);

    $delivery = WebhookDelivery::query()->sole();
    $envelope = json_decode((string) $delivery->payload, true);

    expect($delivery->webhook_endpoint_id)->toBe($subscribed->getKey())
        ->and($envelope)->toMatchArray(['id' => $delivery->event_id, 'type' => 'payment.succeeded', 'api_version' => 'v1'])
        ->and($envelope['data'])->toBe(['payment_id' => 'p1']);
    Queue::assertPushed(DeliverWebhookJob::class, fn (DeliverWebhookJob $job): bool => $job->queue === WebhookDispatcher::QUEUE);
});

it('dispatches nothing when webhooks are switched off', function (): void {
    config(['api.webhooks.enabled' => false]);
    webhookEndpoint();

    expect(app(WebhookDispatcher::class)->dispatch(WebhookEventType::PaymentSucceeded, []))->toBe(0);
    Queue::assertNothingPushed();
});

it('replays a delivery as a new record with the same event id', function (): void {
    $endpoint = webhookEndpoint();
    $original = webhookDelivery($endpoint, ['status' => WebhookDelivery::STATUS_FAILED]);

    $replay = app(WebhookDispatcher::class)->replay($original);

    expect($replay->getKey())->not->toBe($original->getKey())
        ->and($replay->event_id)->toBe($original->event_id)
        ->and($replay->replay_of_id)->toBe($original->getKey())
        ->and($replay->public_id)->not->toBe($original->public_id)
        ->and($replay->payload)->toBe($original->payload);

    $original->forceFill(['payload' => null])->save();

    expect(fn () => app(WebhookDispatcher::class)->replay($original->fresh()))->toThrow(InvalidArgumentException::class);
});

it('scrubs old payloads but keeps the delivery trail', function (): void {
    $endpoint = webhookEndpoint();
    $old = webhookDelivery($endpoint, ['created_at' => now()->subDays(31)]);
    $fresh = webhookDelivery($endpoint);

    expect(app(WebhookRetention::class)->scrubPayloads())->toBe(1)
        ->and($old->fresh()->payload)->toBeNull()
        ->and($fresh->fresh()->payload)->not->toBeNull();
});
