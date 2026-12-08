<?php

use App\Enums\Comms\Audience;
use App\Enums\Comms\DecisionReason;
use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Enums\Comms\SuppressionReason;
use App\Models\Comms\NotificationRule;
use App\Models\Comms\UserNotificationPreference;
use App\Models\User;
use App\Services\Comms\Decision;
use App\Services\Comms\PreferenceEvaluator;
use App\Services\Comms\Recipient;
use App\Services\Comms\SuppressionService;

require_once __DIR__.'/CommsHelpers.php';

/** @return array<string, Decision> kanal anahtarlı kararlar */
function commsDecisions(NotificationEvent $event, Recipient $recipient, bool $explicit = false): array
{
    $out = [];

    foreach (app(PreferenceEvaluator::class)->decide($event, $recipient, $explicit) as $decision) {
        $out[$decision->channel->value] = $decision;
    }

    return $out;
}

it('allows a locked security mail even when the user turned it off', function () {
    $user = User::factory()->owner()->create();
    UserNotificationPreference::factory()->create(['user_id' => $user->id, 'event' => 'user.account_locked', 'channel' => 'mail', 'is_enabled' => false]);

    $decisions = commsDecisions(NotificationEvent::UserAccountLocked, Recipient::forUser($user, Audience::User));

    expect($decisions['mail']->allowed)->toBeTrue();
});

it('lets a critical event override a disabled user preference', function () {
    $user = User::factory()->owner()->create();
    $event = NotificationEvent::SecuritySentinelTamper;

    UserNotificationPreference::factory()->create(['user_id' => $user->id, 'event' => $event->value, 'channel' => 'mail', 'is_enabled' => false]);

    $decisions = commsDecisions($event, Recipient::forUser($user));

    expect($decisions['mail']->allowed)->toBeTrue()
        ->and($decisions['mail']->reason)->toBe(DecisionReason::Forced);
});

it('respects a user override for a non-critical event', function () {
    $user = User::factory()->owner()->create();
    $event = NotificationEvent::LicenseExpiring;

    expect(commsDecisions($event, Recipient::forUser($user))['database']->allowed)->toBeTrue();

    UserNotificationPreference::factory()->create(['user_id' => $user->id, 'event' => $event->value, 'channel' => 'database', 'is_enabled' => false]);

    $decision = commsDecisions($event, Recipient::forUser($user))['database'];

    expect($decision->allowed)->toBeFalse()->and($decision->reason)->toBe(DecisionReason::UserDisabled);
});

it('respects a disabled notification rule for the recipient role', function () {
    $user = User::factory()->owner()->create();
    NotificationRule::factory()->create(['event' => 'license.expiring', 'channel' => 'database', 'audience_type' => 'role', 'audience_role' => 'owner', 'is_enabled' => false]);

    $decision = commsDecisions(NotificationEvent::LicenseExpiring, Recipient::forUser($user))['database'];

    expect($decision->allowed)->toBeFalse()->and($decision->reason)->toBe(DecisionReason::RuleDisabled);
});

it('denies staff whose role is not eligible for the event', function () {
    $admin = User::factory()->admin()->create();

    $decisions = commsDecisions(NotificationEvent::SecuritySentinelTamper, Recipient::forUser($admin));

    expect(collect($decisions)->every(fn (Decision $d): bool => ! $d->allowed))->toBeTrue()
        ->and(collect($decisions)->first()->reason)->toBe(DecisionReason::PermissionMissing);
});

it('does not notify inactive users about regular events', function () {
    $user = User::factory()->owner()->inactive()->create();

    $decisions = commsDecisions(NotificationEvent::LicenseExpiring, Recipient::forUser($user));

    expect(collect($decisions)->every(fn (Decision $d): bool => ! $d->allowed))->toBeTrue()
        ->and(collect($decisions)->first()->reason)->toBe(DecisionReason::InactiveRecipient);
});

it('blocks a suppressed address but lets a soft reason through for transactional mail', function () {
    $customer = commsCustomer();
    $recipient = Recipient::forCustomer($customer);
    $service = app(SuppressionService::class);

    $service->suppress(MessageChannel::Mail, 'musteri@example.com', SuppressionReason::Unsubscribe);

    // Abonelikten çıkış, işlemsel (faturalama) iletiyi engellemez.
    expect(commsDecisions(NotificationEvent::PaymentFailed, $recipient)['mail']->allowed)->toBeTrue();

    $service->suppress(MessageChannel::Mail, 'musteri@example.com', SuppressionReason::BounceHard);

    $decision = commsDecisions(NotificationEvent::PaymentFailed, $recipient)['mail'];

    expect($decision->allowed)->toBeFalse()->and($decision->reason)->toBe(DecisionReason::Suppressed);
});

it('denies a recipient without an address for the channel', function () {
    $customer = commsCustomer(['email' => null]);

    $decision = commsDecisions(NotificationEvent::PaymentFailed, Recipient::forCustomer($customer))['mail'];

    expect($decision->allowed)->toBeFalse()->and($decision->reason)->toBe(DecisionReason::NoAddress);
});
