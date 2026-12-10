<?php

use App\Enums\Comms\MessageEventType;
use App\Enums\Comms\MessageStatus;
use App\Models\Comms\OutboundMessage;
use App\Models\User;
use App\Notifications\Comms\CatalogNotification;
use App\Services\Comms\DeliveryOutcome;
use App\Services\Comms\MessageDelivery;
use App\Services\Comms\Transport\MailEnvelope;
use App\Services\Comms\Transport\MailTransportManager;
use App\Services\Comms\Transport\TransportResult;

require_once __DIR__.'/CommsHelpers.php';

function commsEnvelope(): MailEnvelope
{
    return new MailEnvelope('ada@example.com', 'Konu', '<p>x</p>', 'x', 'ref-1', []);
}

it('moves on to the next driver after a temporary failure', function () {
    commsFakeTransport('first', fn (string $n) => TransportResult::temporaryFailure($n, 'timeout'));
    commsFakeTransport('second', fn (string $n) => TransportResult::accepted($n, 'id-1'));
    commsUseTransports(['first', 'second']);

    $result = app(MailTransportManager::class)->send(commsEnvelope());

    expect($result->accepted)->toBeTrue()
        ->and($result->driver)->toBe('second')
        ->and($result->failedDrivers)->toBe(['first']);
});

it('does not fail over after a permanent rejection', function () {
    commsFakeTransport('first', fn (string $n) => TransportResult::permanentFailure($n, 'mailbox unknown'));
    commsFakeTransport('second', fn (string $n) => TransportResult::accepted($n));
    commsUseTransports(['first', 'second']);

    $result = app(MailTransportManager::class)->send(commsEnvelope());

    expect($result->accepted)->toBeFalse()->and($result->permanent)->toBeTrue()->and($result->driver)->toBe('first');
});

it('uses the log driver only outside production when suppression is on', function () {
    commsFakeTransport('first', fn (string $n) => TransportResult::accepted($n));
    config(['comms.mail.transports' => ['first'], 'comms.mail.suppress_in_non_production' => true]);

    expect(app(MailTransportManager::class)->order())->toBe(['log']);
});

it('tells staff when the backup driver took over', function () {
    User::factory()->owner()->create();
    commsFakeTransport('first', fn (string $n) => TransportResult::temporaryFailure($n, 'down'));
    commsFakeTransport('second', fn (string $n) => TransportResult::accepted($n, 'id-9'));
    commsUseTransports(['first', 'second']);

    $message = OutboundMessage::factory()->create(['recipient_encrypted' => 'ada@example.com']);
    app(MessageDelivery::class)->deliverMail($message, commsEnvelope());

    expect($message->fresh()->status)->toBe(MessageStatus::Sent)
        ->and($message->fresh()->driver)->toBe('second')
        ->and(DB::table('notifications')->where('type', CatalogNotification::class)->count())->toBe(1);
});

it('keeps a message queued for retry after a temporary failure and fails it on a permanent one', function () {
    commsFakeTransport('first', fn (string $n) => TransportResult::temporaryFailure($n, 'timeout'));
    commsUseTransports(['first']);

    $message = OutboundMessage::factory()->create();
    $outcome = app(MessageDelivery::class)->deliverMail($message, commsEnvelope());

    expect($outcome)->toBe(DeliveryOutcome::Retry)
        ->and($message->fresh()->status)->toBe(MessageStatus::Queued)
        ->and($message->events()->where('type', MessageEventType::RetryScheduled->value)->count())->toBe(1);

    commsFakeTransport('perm', fn (string $n) => TransportResult::permanentFailure($n, 'rejected'));
    commsUseTransports(['perm']);

    $other = OutboundMessage::factory()->create();
    app(MessageDelivery::class)->deliverMail($other, commsEnvelope());

    expect($other->fresh()->status)->toBe(MessageStatus::Failed);
});
