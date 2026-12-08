<?php

use App\Enums\Comms\MessageStatus;
use App\Models\Comms\OutboundMessage;
use App\Models\User;
use App\Notifications\Users\AccountLocked;
use App\Notifications\Users\EmailChanged;
use App\Notifications\Users\UserInvitation;
use App\Services\Comms\Jobs\RetrySensitiveMessageJob;
use App\Services\Comms\Transport\TransportResult;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Support\Facades\Queue;

require_once __DIR__.'/CommsHelpers.php';

it('sends a one-time link synchronously but never stores it', function () {
    Queue::fake();
    $captured = commsCaptureMail();
    $user = User::factory()->editor()->create();

    $user->notifyNow(new UserInvitation('SECRET-RESET-TOKEN'));

    $message = OutboundMessage::query()->sole();
    $stored = json_encode(DB::table('comms_outbound_messages')->find($message->id));

    Queue::assertNothingPushed();

    expect($captured)->toHaveCount(1)
        ->and($captured[0]->html.$captured[0]->text)->toContain('SECRET-RESET-TOKEN')
        ->and($message->status)->toBe(MessageStatus::Sent)
        ->and($stored)->not->toContain('SECRET-RESET-TOKEN')
        ->and($message->body_html.$message->body_text.$message->last_error)->not->toContain('SECRET-RESET-TOKEN')
        ->and(DB::table('notifications')->get()->toJson())->not->toContain('SECRET-RESET-TOKEN');
});

it('keeps the unlock signature out of the stored record', function () {
    $captured = commsCaptureMail();
    $user = User::factory()->editor()->create();

    $user->notifyNow(new AccountLocked);

    $stored = json_encode(DB::table('comms_outbound_messages')->get());

    expect($captured)->toHaveCount(1)
        ->and($captured[0]->text)->toContain('signature=')
        ->and($stored)->not->toContain('signature=');
});

it('still sends mail to an inactive account for locked security notices', function () {
    $captured = commsCaptureMail();
    $user = User::factory()->editor()->inactive()->create();

    $user->notifyNow(new EmailChanged);

    expect($captured)->toHaveCount(1);
});

it('queues an encrypted, short-lived retry when the first inline attempt fails temporarily', function () {
    Queue::fake();
    $attempts = 0;
    commsFakeTransport('flaky', function (string $name) use (&$attempts) {
        return ++$attempts === 1
            ? TransportResult::temporaryFailure($name, 'connection timed out')
            : TransportResult::accepted($name, 'ok-'.$attempts);
    });
    commsUseTransports(['flaky']);
    $user = User::factory()->editor()->create();

    $user->notifyNow(new UserInvitation('SECRET-RESET-TOKEN'));

    $message = OutboundMessage::query()->sole();
    Queue::assertPushed(RetrySensitiveMessageJob::class, function (RetrySensitiveMessageJob $job) use ($message): bool {
        return $job->message->is($message) && $job instanceof ShouldBeEncrypted && $job->retryUntil()->lte(now()->addMinutes(15)->addSecond());
    });

    expect($message->status)->not->toBe(MessageStatus::Failed)
        ->and(json_encode(DB::table('comms_outbound_messages')->find($message->id)))->not->toContain('SECRET-RESET-TOKEN');
});

it('delivers the link on the retry and still never stores it', function () {
    $attempts = 0;
    commsFakeTransport('flaky', function (string $name) use (&$attempts) {
        return ++$attempts === 1
            ? TransportResult::temporaryFailure($name, 'connection timed out')
            : TransportResult::accepted($name, 'ok-'.$attempts);
    });
    commsUseTransports(['flaky']);
    $user = User::factory()->editor()->create();

    // Eşzamanlı kuyruk yeniden deneme işini hemen çalıştırır.
    $user->notifyNow(new UserInvitation('SECRET-RESET-TOKEN'));

    $message = OutboundMessage::query()->sole();

    expect($attempts)->toBe(2)
        ->and($message->status)->toBe(MessageStatus::Sent)
        ->and(json_encode(DB::table('comms_outbound_messages')->find($message->id)))->not->toContain('SECRET-RESET-TOKEN');
});

it('does not retry a permanent failure of a sensitive message', function () {
    Queue::fake();
    commsFakeTransport('rejecting', fn (string $name) => TransportResult::permanentFailure($name, 'mailbox does not exist'));
    commsUseTransports(['rejecting']);
    $user = User::factory()->editor()->create();

    $user->notifyNow(new UserInvitation('SECRET-RESET-TOKEN'));

    Queue::assertNotPushed(RetrySensitiveMessageJob::class);

    expect(OutboundMessage::query()->sole()->status)->toBe(MessageStatus::Failed);
});
