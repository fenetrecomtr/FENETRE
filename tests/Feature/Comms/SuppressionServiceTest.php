<?php

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationCategory;
use App\Enums\Comms\SuppressionReason;
use App\Models\Comms\Suppression;
use App\Services\Comms\SuppressionService;

beforeEach(function () {
    $this->service = app(SuppressionService::class);
});

it('matches addresses regardless of case and whitespace', function () {
    $this->service->suppress(MessageChannel::Mail, 'Ada@Example.com', SuppressionReason::BounceHard);

    expect($this->service->isSuppressed(MessageChannel::Mail, '  ada@example.COM ', NotificationCategory::Billing))->toBeTrue()
        ->and($this->service->isSuppressed(MessageChannel::Mail, 'other@example.com', NotificationCategory::Billing))->toBeFalse()
        ->and($this->service->isSuppressed(MessageChannel::Sms, 'ada@example.com', NotificationCategory::Billing))->toBeFalse();
});

it('stores the address encrypted and only its hash searchable', function () {
    $row = $this->service->suppress(MessageChannel::Mail, 'ada@example.com', SuppressionReason::Complaint);

    $raw = DB::table('comms_suppressions')->where('id', $row->id)->first();

    expect($raw->address_encrypted)->not->toContain('ada@example.com')
        ->and($raw->address_hash)->toHaveLength(64)
        ->and($row->fresh()->address_encrypted)->toBe('ada@example.com');
});

it('keeps unsubscribed addresses from receiving marketing but not transactional mail', function () {
    $this->service->suppress(MessageChannel::Mail, 'ada@example.com', SuppressionReason::Unsubscribe);

    expect($this->service->isSuppressed(MessageChannel::Mail, 'ada@example.com', NotificationCategory::Marketing))->toBeTrue()
        ->and($this->service->isSuppressed(MessageChannel::Mail, 'ada@example.com', NotificationCategory::Security))->toBeFalse();
});

it('ignores lifted and expired entries', function () {
    $row = $this->service->suppress(MessageChannel::Mail, 'ada@example.com', SuppressionReason::BounceHard);
    $this->service->lift($row);

    expect($this->service->isSuppressed(MessageChannel::Mail, 'ada@example.com', NotificationCategory::Billing))->toBeFalse()
        ->and(Suppression::query()->count())->toBe(1);

    $this->service->suppress(MessageChannel::Mail, 'bob@example.com', SuppressionReason::BounceHard, expiresAt: now()->subMinute());

    expect($this->service->isSuppressed(MessageChannel::Mail, 'bob@example.com', NotificationCategory::Billing))->toBeFalse();
});

it('reactivates a lifted entry for the same reason instead of duplicating it', function () {
    $row = $this->service->suppress(MessageChannel::Mail, 'ada@example.com', SuppressionReason::BounceHard);
    $this->service->lift($row);
    $this->service->suppress(MessageChannel::Mail, 'ada@example.com', SuppressionReason::BounceHard);

    expect(Suppression::query()->count())->toBe(1)
        ->and($this->service->isSuppressed(MessageChannel::Mail, 'ada@example.com', NotificationCategory::Billing))->toBeTrue();
});
