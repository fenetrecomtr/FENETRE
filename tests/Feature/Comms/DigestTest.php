<?php

use App\Enums\Comms\DecisionReason;
use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Models\Comms\OutboundMessage;
use App\Models\Comms\UserNotificationPreference;
use App\Models\User;
use App\Services\Comms\Digest\DigestPreference;
use App\Services\Comms\Digest\DigestSender;
use App\Services\Comms\PreferenceEvaluator;
use App\Services\Comms\Recipient;
use App\Settings\NotificationSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Panel bildirim kutusuna verilen ciddiyette kayıt ekler. */
function inboxItem(User $user, string $severity, string $title, ?CarbonImmutable $at = null): void
{
    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'test',
        'data' => ['title' => $title, 'body' => 'ayrıntı', 'viewData' => ['severity' => $severity]],
        'created_at' => $at ?? now(),
    ]);
}

function enableDigest(bool $on = true, string $at = '08:00'): void
{
    $settings = app(NotificationSettings::class);
    $settings->digest_enabled = $on;
    $settings->digest_send_at = $at;
    $settings->save();
}

beforeEach(function () {
    Cache::flush();
    $this->admin = User::factory()->admin()->create();
});

it('is off by default and sends nothing', function () {
    app(DigestPreference::class)->set($this->admin, true);
    inboxItem($this->admin, 'info', 'Kayıt');

    expect(app(DigestSender::class)->sendDue(CarbonImmutable::now('UTC')->setTime(9, 0)))->toBe(0)
        ->and(OutboundMessage::query()->count())->toBe(0);
});

it('mails an opted-in admin one digest of info items only, once per day', function () {
    enableDigest();
    app(DigestPreference::class)->set($this->admin, true);
    inboxItem($this->admin, 'info', 'Bilgi Bir');
    inboxItem($this->admin, 'info', 'Bilgi İki');
    inboxItem($this->admin, 'critical', 'Kritik Olay');
    inboxItem($this->admin, 'info', 'Çok Eski', now()->subDays(3)->toImmutable());

    $now = CarbonImmutable::parse(now()->format('Y-m-d').' 09:00', 'UTC');

    expect(app(DigestSender::class)->sendDue($now))->toBe(1)
        ->and(app(DigestSender::class)->sendDue($now))->toBe(0);

    $message = OutboundMessage::query()->where('event', NotificationEvent::SystemDigestDaily->value)->sole();

    expect($message->channel)->toBe(MessageChannel::Mail)
        ->and($message->body_text)->toContain('Bilgi Bir', 'Bilgi İki')
        ->and($message->body_text)->not->toContain('Kritik Olay', 'Çok Eski');
});

it('does not send before the configured time or to users who did not opt in', function () {
    enableDigest(at: '12:00');
    app(DigestPreference::class)->set($this->admin, true);
    inboxItem($this->admin, 'info', 'Bilgi');
    $other = User::factory()->admin()->create();
    inboxItem($other, 'info', 'Bilgi');

    expect(app(DigestSender::class)->sendDue(CarbonImmutable::now('UTC')->setTime(11, 59)))->toBe(0);

    $sent = app(DigestSender::class)->sendDue(CarbonImmutable::now('UTC')->setTime(12, 0));

    expect($sent)->toBe(1)->and(OutboundMessage::query()->count())->toBe(1);
});

it('moves the immediate email of an info event into the digest but never touches critical events', function () {
    enableDigest();
    $event = NotificationEvent::MonitoringInstallationRecovered;
    UserNotificationPreference::factory()->create(['user_id' => $this->admin->getKey(), 'event' => $event->value, 'channel' => 'mail', 'is_enabled' => true]);
    $evaluator = app(PreferenceEvaluator::class);
    $mailOf = fn (NotificationEvent $e) => collect($evaluator->decide($e, Recipient::forUser($this->admin->fresh())))->firstWhere('channel', MessageChannel::Mail);

    // Özet seçilmedi: e-posta anında gider.
    expect($mailOf($event)->reason)->toBe(DecisionReason::Allowed);

    // Özet seçildi: e-posta özete kayar, panel bildirimi etkilenmez.
    app(DigestPreference::class)->set($this->admin, true);
    $decisions = collect($evaluator->decide($event, Recipient::forUser($this->admin->fresh())));

    expect($decisions->firstWhere('channel', MessageChannel::Mail)->reason)->toBe(DecisionReason::Digested)
        ->and($decisions->firstWhere('channel', MessageChannel::Database)->allowed)->toBeTrue()
        ->and($mailOf(NotificationEvent::MonitoringInstallationDown)->reason)->toBe(DecisionReason::Forced);

    // Sistem genelinde kapalıyken tercih işlemez.
    enableDigest(false);
    expect($mailOf($event)->allowed)->toBeTrue();
});
