<?php

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageEventType;
use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationCategory;
use App\Models\Comms\MessageEvent;
use App\Models\Comms\OutboundMessage;
use App\Models\Comms\Suppression;
use App\Services\Comms\MessageStatusRecorder;
use App\Services\Comms\SuppressionService;

beforeEach(function () {
    $this->recorder = app(MessageStatusRecorder::class);
    $this->message = OutboundMessage::factory()->create(['recipient_encrypted' => 'ada@example.com', 'category' => NotificationCategory::Billing]);
});

it('walks the happy path queued, sent, delivered', function () {
    $this->recorder->record($this->message, MessageEventType::Sent, attributes: ['driver' => 'log']);
    $this->recorder->record($this->message, MessageEventType::Delivered, 'evt-1');

    expect($this->message->fresh()->status)->toBe(MessageStatus::Delivered)
        ->and($this->message->events()->count())->toBe(2);
});

it('ignores a repeated provider event id (idempotent webhooks)', function () {
    $this->recorder->record($this->message, MessageEventType::Sent);

    expect($this->recorder->record($this->message, MessageEventType::Delivered, 'evt-1'))->toBeTrue()
        ->and($this->recorder->record($this->message, MessageEventType::Delivered, 'evt-1'))->toBeFalse()
        ->and($this->message->events()->where('type', 'delivered')->count())->toBe(1);
});

it('does not move a delivered message back to a lower status', function () {
    $this->recorder->record($this->message, MessageEventType::Sent);
    $this->recorder->record($this->message, MessageEventType::Delivered);
    $this->recorder->record($this->message, MessageEventType::Sent);

    expect($this->message->fresh()->status)->toBe(MessageStatus::Delivered);
});

it('suppresses the address after a hard bounce', function () {
    $this->recorder->record($this->message, MessageEventType::Sent);
    $this->recorder->record($this->message, MessageEventType::BouncedHard, 'evt-2', 'mailbox unknown');

    expect($this->message->fresh()->status)->toBe(MessageStatus::Bounced)
        ->and(app(SuppressionService::class)->isSuppressed(MessageChannel::Mail, 'ada@example.com', NotificationCategory::Billing))->toBeTrue();
});

it('suppresses the address after a complaint', function () {
    $this->recorder->record($this->message, MessageEventType::Sent);
    $this->recorder->record($this->message, MessageEventType::Complained, 'evt-3');

    expect($this->message->fresh()->status)->toBe(MessageStatus::Complained)
        ->and(app(SuppressionService::class)->isSuppressed(MessageChannel::Mail, 'ada@example.com', NotificationCategory::Security))->toBeTrue();
});

it('keeps the event log append-only', function () {
    $this->recorder->record($this->message, MessageEventType::Sent);
    $event = MessageEvent::query()->firstOrFail();

    expect(fn () => $event->update(['detail' => 'x']))->toThrow(LogicException::class)
        ->and(fn () => $event->delete())->toThrow(LogicException::class);
});

it('suppresses an address only after the soft bounce threshold within the window, with an expiry', function () {
    config(['comms.suppression.soft_bounce_threshold' => 3, 'comms.suppression.soft_bounce_days' => 7]);
    $suppressions = app(SuppressionService::class);

    foreach (range(1, 2) as $i) {
        $this->recorder->record($this->message, MessageEventType::BouncedSoft, "soft-{$i}");
    }

    expect($suppressions->isSuppressed(MessageChannel::Mail, 'ada@example.com', NotificationCategory::Product))->toBeFalse();

    $this->recorder->record($this->message, MessageEventType::BouncedSoft, 'soft-3');

    $entry = Suppression::query()->where('reason', 'bounce_soft')->firstOrFail();

    expect($suppressions->isSuppressed(MessageChannel::Mail, 'ada@example.com', NotificationCategory::Product))->toBeTrue()
        ->and($entry->expires_at)->not->toBeNull()
        ->and($entry->expires_at->between(now()->addDays(6), now()->addDays(8)))->toBeTrue();
});

it('does not count soft bounces older than the window', function () {
    config(['comms.suppression.soft_bounce_threshold' => 2, 'comms.suppression.window_days' => 30]);

    $this->recorder->record($this->message, MessageEventType::BouncedSoft, 'old-1');
    MessageEvent::query()->update(['occurred_at' => now()->subDays(40)]);
    $this->recorder->record($this->message, MessageEventType::BouncedSoft, 'new-1');

    expect(Suppression::query()->count())->toBe(0);
});

it('honours a hard bounce threshold above one', function () {
    config(['comms.suppression.hard_bounce_threshold' => 2]);

    $this->recorder->record($this->message, MessageEventType::BouncedHard, 'hard-1');
    expect(Suppression::query()->count())->toBe(0);

    $this->recorder->record($this->message, MessageEventType::BouncedHard, 'hard-2');
    expect(Suppression::query()->where('reason', 'bounce_hard')->count())->toBe(1);
});

it('suppresses on a complaint immediately', function () {
    $this->recorder->record($this->message, MessageEventType::Complained, 'c-1');

    expect(Suppression::query()->where('reason', 'complaint')->count())->toBe(1);
});
