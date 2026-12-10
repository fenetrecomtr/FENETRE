<?php

use App\Enums\Comms\DecisionReason;
use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Filament\Pages\Comms\NotificationPreferences;
use App\Models\Comms\NotificationRule;
use App\Models\Comms\UserNotificationPreference;
use App\Models\User;
use App\Services\Comms\Decision;
use App\Services\Comms\Panel\UserPreferenceMatrix;
use App\Services\Comms\PreferenceEvaluator;
use App\Services\Comms\Recipient;
use Database\Seeders\Comms\CommsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(CommsSeeder::class);
});

/** Kararın verilen kanal için sonucu. */
function channelDecision(User $user, NotificationEvent $event, MessageChannel $channel): Decision
{
    $decisions = collect(app(PreferenceEvaluator::class)->decide($event, Recipient::forUser($user)));

    return $decisions->first(fn (Decision $decision): bool => $decision->channel === $channel);
}

it('saves a preference and the evaluator applies it for that user only', function () {
    $user = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    $this->actingAs($user);
    $key = UserPreferenceMatrix::stateKey(NotificationEvent::LicenseModuleRequested);

    expect(channelDecision($user, NotificationEvent::LicenseModuleRequested, MessageChannel::Mail)->allowed)->toBeTrue();

    Livewire::test(NotificationPreferences::class)
        ->fillForm(['matrix' => [$key => ['mail' => false]]])
        ->call('save');

    $decision = channelDecision($user, NotificationEvent::LicenseModuleRequested, MessageChannel::Mail);

    expect($decision->allowed)->toBeFalse()
        ->and($decision->reason)->toBe(DecisionReason::UserDisabled)
        ->and(channelDecision($other, NotificationEvent::LicenseModuleRequested, MessageChannel::Mail)->allowed)->toBeTrue()
        ->and(UserNotificationPreference::query()->where('user_id', $user->getKey())->count())->toBe(1);
});

it('removes the override when the choice matches the system rule again', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user);
    $key = UserPreferenceMatrix::stateKey(NotificationEvent::LicenseModuleRequested);

    $page = Livewire::test(NotificationPreferences::class);
    $page->fillForm(['matrix' => [$key => ['mail' => false]]])->call('save');
    expect(UserNotificationPreference::query()->count())->toBe(1);

    $page->fillForm(['matrix' => [$key => ['mail' => true]]])->call('save');
    expect(UserNotificationPreference::query()->count())->toBe(0)
        ->and(channelDecision($user, NotificationEvent::LicenseModuleRequested, MessageChannel::Mail)->allowed)->toBeTrue();
});

it('ignores attempts to change locked cells and critical events', function () {
    $user = User::factory()->owner()->create();
    $this->actingAs($user);

    $rule = NotificationRule::query()->where('event', NotificationEvent::LicenseModuleRequested->value)->where('channel', 'mail')->where('audience_role', 'owner')->firstOrFail();
    $rule->forceFill(['is_locked' => true])->save();
    $locked = UserPreferenceMatrix::stateKey(NotificationEvent::LicenseModuleRequested);

    // Arayüz yolu: kilitli hücreye yazmaya çalışmak kayıt bırakmaz.
    Livewire::test(NotificationPreferences::class)
        ->fillForm(['matrix' => [$locked => ['mail' => false]]])
        ->call('save');

    expect(UserNotificationPreference::query()->count())->toBe(0);

    // İstemci disabled alanları göndermez; doğrudan servis çağrısıyla da kilitli hücre yazılamaz.
    app(UserPreferenceMatrix::class)->save($user, [
        NotificationEvent::SecuritySentinelTamper->value => ['mail' => false, 'database' => false],
        NotificationEvent::LicenseModuleRequested->value => ['mail' => false],
    ]);

    expect(UserNotificationPreference::query()->count())->toBe(0)
        ->and(channelDecision($user, NotificationEvent::SecuritySentinelTamper, MessageChannel::Mail)->allowed)->toBeTrue()
        ->and(channelDecision($user, NotificationEvent::LicenseModuleRequested, MessageChannel::Mail)->allowed)->toBeTrue();
});

it('lists only the events the role can receive', function () {
    $viewer = User::factory()->viewer()->create();
    $admin = User::factory()->admin()->create();

    $viewerEvents = collect(app(UserPreferenceMatrix::class)->for($viewer))->map(fn (array $row): string => $row['event']->value);
    $adminEvents = collect(app(UserPreferenceMatrix::class)->for($admin))->map(fn (array $row): string => $row['event']->value);

    expect($adminEvents)->toContain(NotificationEvent::LicenseModuleRequested->value)
        ->and($adminEvents->count())->toBeGreaterThan($viewerEvents->count())
        ->and($viewerEvents)->not->toContain(NotificationEvent::SecuritySentinelTamper->value);
});

it('does not accept preferences for events the user cannot receive', function () {
    $viewer = User::factory()->viewer()->create();

    app(UserPreferenceMatrix::class)->save($viewer, [NotificationEvent::SecuritySentinelTamper->value => ['mail' => false]]);

    expect(UserNotificationPreference::query()->count())->toBe(0);
});

it('opens the page for every role', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create());

    $this->get(NotificationPreferences::getUrl())->assertSuccessful();
})->with(['viewer', 'support', 'editor', 'admin', 'owner']);
