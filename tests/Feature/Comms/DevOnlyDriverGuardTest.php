<?php

use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationEvent;
use App\Models\Comms\OutboundMessage;
use App\Services\Comms\NotificationDispatcher;
use App\Services\Comms\Transport\LogMailTransport;
use App\Services\Comms\Transport\LogSmsGateway;
use App\Services\Comms\Transport\MailEnvelope;
use App\Services\Comms\Transport\NullMailTransport;
use App\Services\Comms\Transport\NullSmsGateway;
use App\Services\Comms\Transport\SmsMessage;

require_once __DIR__.'/CommsHelpers.php';

/*
| `log`/`array` sürücüleri üretimde "gönderildi" kaydı bırakmaz: gerçekte hiçbir şey gitmeyen ileti başarılı görünmemeli.
*/

function asProduction(): void
{
    app()->detectEnvironment(fn (): string => 'production');
}

it('accepts log drivers outside production', function () {
    $envelope = new MailEnvelope('a@example.test', 'Konu', '<p>x</p>', 'x', 'ref-1');

    expect((new LogMailTransport)->send($envelope)->accepted)->toBeTrue()
        ->and((new LogSmsGateway)->send(new SmsMessage('+905321112233', 'Merhaba', 'ref-2', 'gsm7', 1))->accepted)->toBeTrue();
});

it('rejects the log drivers permanently in production', function () {
    asProduction();

    $mail = (new LogMailTransport)->send(new MailEnvelope('a@example.test', 'Konu', '<p>x</p>', 'x', 'ref-1'));
    $sms = (new LogSmsGateway)->send(new SmsMessage('+905321112233', 'Merhaba', 'ref-2', 'gsm7', 1));

    expect($mail->accepted)->toBeFalse()->and($mail->permanent)->toBeTrue()
        ->and($sms->accepted)->toBeFalse()->and($sms->permanent)->toBeTrue()
        ->and((new LogSmsGateway)->validateConfiguration())->not->toBe([]);
});

it('rejects the null drivers permanently in production', function () {
    expect((new NullMailTransport)->send(new MailEnvelope('a@example.test', 'Konu', '<p>x</p>', 'x', 'ref-1'))->accepted)->toBeTrue();

    asProduction();

    $mail = (new NullMailTransport)->send(new MailEnvelope('a@example.test', 'Konu', '<p>x</p>', 'x', 'ref-1'));
    $sms = (new NullSmsGateway)->send(new SmsMessage('+905321112233', 'Merhaba', 'ref-2', 'gsm7', 1));

    expect($mail->accepted)->toBeFalse()->and($mail->permanent)->toBeTrue()
        ->and($sms->accepted)->toBeFalse()->and($sms->permanent)->toBeTrue()
        ->and((new NullSmsGateway)->validateConfiguration())->not->toBe([]);
});

it('records a failed message instead of a sent one when production still points at the log mailer', function () {
    asProduction();
    config(['comms.mail.transports' => ['laravel'], 'comms.mail.mailer' => 'log', 'comms.mail.suppress_in_non_production' => false, 'mail.mailers.log.transport' => 'log']);

    app(NotificationDispatcher::class)->dispatch(NotificationEvent::PaymentFailed, [
        'customer' => commsCustomer(),
        'data' => ['customer.name' => 'X', 'payment.amount' => '1', 'reason' => 'declined'],
    ]);

    $message = OutboundMessage::query()->sole();

    expect($message->status)->toBe(MessageStatus::Failed)
        ->and($message->last_error)->toContain('not allowed in production');
});
