<?php

use App\Enums\Comms\NotificationCategory;
use App\Models\Comms\OutboundMessage;
use App\Services\Comms\MessagePruner;

it('refuses to change immutable fields or rewrite a body', function () {
    $message = OutboundMessage::factory()->create();

    expect(fn () => $message->update(['event' => 'other.event']))->toThrow(LogicException::class);
    expect(fn () => $message->update(['body_text' => 'rewritten']))->toThrow(LogicException::class);
    expect(fn () => $message->delete())->toThrow(LogicException::class);
});

it('stores the recipient address encrypted and shows it masked', function () {
    $message = OutboundMessage::factory()->create(['recipient_encrypted' => 'ada@example.com']);

    $raw = DB::table('comms_outbound_messages')->where('id', $message->id)->value('recipient_encrypted');

    expect($raw)->not->toContain('ada@example.com')
        ->and($message->maskedRecipient())->not->toContain('ada@example.com')
        ->and($message->maskedRecipient())->toEndWith('@example.com');
});

it('purges bodies after the body retention and deletes rows after the metadata retention', function () {
    config(['comms.retention' => ['body_days' => 90, 'meta_days' => 400, 'security_days' => 730]]);

    $fresh = OutboundMessage::factory()->create();
    $old = OutboundMessage::factory()->create(['created_at' => now()->subDays(120)]);
    $ancient = OutboundMessage::factory()->create(['created_at' => now()->subDays(450)]);
    $securityOld = OutboundMessage::factory()->create(['category' => NotificationCategory::Security, 'created_at' => now()->subDays(450)]);

    $result = app(MessagePruner::class)->prune();

    expect($result['messages_deleted'])->toBe(1)
        ->and(OutboundMessage::query()->whereKey($ancient->id)->exists())->toBeFalse()
        ->and(OutboundMessage::query()->whereKey($securityOld->id)->exists())->toBeTrue()
        ->and($old->fresh()->body_text)->toBeNull()
        ->and($old->fresh()->body_purged_at)->not->toBeNull()
        ->and($fresh->fresh()->body_text)->not->toBeNull();
});
