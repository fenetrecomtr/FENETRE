<?php

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Models\Comms\OutboundMessage;
use App\Models\Comms\Suppression;
use App\Services\Comms\Address;
use App\Services\Comms\Mail\DsnBounceParser;
use App\Services\Comms\Mail\InboundMail;
use App\Services\Comms\Mail\InboundMailbox;
use App\Services\Comms\Mail\InboundMailPoller;
use App\Services\Comms\Mail\MailEventProcessor;

function dsn(string $ref, string $status, string $id = '<dsn-1@mx.test>'): string
{
    return "From: MAILER-DAEMON@mx.test\r\nMessage-ID: {$id}\r\nContent-Type: multipart/report; report-type=delivery-status; boundary=b\r\n\r\n"
        ."--b\r\nContent-Type: message/delivery-status\r\n\r\nFinal-Recipient: rfc822; ada@example.com\r\nAction: failed\r\nStatus: {$status}\r\nDiagnostic-Code: smtp; 550 5.1.1 user unknown\r\n\r\n"
        ."--b\r\nContent-Type: text/rfc822-headers\r\n\r\nX-Message-Ref: {$ref}\r\nSubject: Test\r\n\r\n--b--";
}

/** @param  list<InboundMail>  $mails */
function fakeMailbox(array $mails, bool $configured = true): InboundMailbox
{
    return new class($mails, $configured) implements InboundMailbox
    {
        public array $acknowledged = [];

        public function __construct(private readonly array $mails, private readonly bool $configured) {}

        public function isConfigured(): bool
        {
            return $this->configured;
        }

        public function unread(int $limit): array
        {
            return array_slice($this->mails, 0, $limit);
        }

        public function acknowledge(InboundMail $mail): void
        {
            $this->acknowledged[] = $mail->id;
        }
    };
}

it('parses hard, soft and complaint reports', function () {
    $parser = new DsnBounceParser;
    $ref = '01ARZ3NDEKTSV4RRFFQ69G5FAV';

    expect($parser->parse(dsn($ref, '5.1.1'))->type->value)->toBe('bounced_hard')
        ->and($parser->parse(dsn($ref, '4.2.2'))->type->value)->toBe('bounced_soft')
        ->and($parser->parse(dsn($ref, '5.1.1'))->messageRef)->toBe($ref)
        ->and($parser->parse("Feedback-Type: abuse\r\nX-Message-Ref: {$ref}\r\n")->type->value)->toBe('complained')
        ->and($parser->parse(dsn($ref, '2.0.0')))->toBeNull()
        ->and($parser->parse("Subject: hello\r\n\r\nplain mail"))->toBeNull();
});

it('applies mailbox bounces to messages, suppresses hard ones and acknowledges every mail', function () {
    $hard = OutboundMessage::factory()->status(MessageStatus::Sent)->create(['recipient_encrypted' => 'ada@example.com', 'recipient_hash' => Address::hash(MessageChannel::Mail, 'ada@example.com')]);
    $mailbox = fakeMailbox([
        new InboundMail('1', dsn($hard->public_id, '5.1.1')),
        new InboundMail('2', "Subject: newsletter\r\n\r\nhi"),
    ]);
    $poller = new InboundMailPoller(new DsnBounceParser, app(MailEventProcessor::class), $mailbox);

    $result = $poller->poll();
    $again = (new InboundMailPoller(new DsnBounceParser, app(MailEventProcessor::class), fakeMailbox([new InboundMail('1', dsn($hard->public_id, '5.1.1'))])))->poll();

    expect($result)->toBe(['read' => 2, 'processed' => 1, 'ignored' => 1, 'duplicate' => 0])
        ->and($mailbox->acknowledged)->toBe(['1', '2'])
        ->and($hard->fresh()->status)->toBe(MessageStatus::Bounced)
        ->and(Suppression::query()->where('reason', 'bounce_hard')->count())->toBe(1)
        ->and($again['duplicate'])->toBe(1);
});

it('skips an unconfigured mailbox', function () {
    $poller = new InboundMailPoller(new DsnBounceParser, app(MailEventProcessor::class), fakeMailbox([], configured: false));

    expect($poller->poll())->toBeNull();
    // Geliştirici ortamındaki gerçek IMAP bilgisi teste sızmasın: kutu açıkça kapatılır.
    config(['comms.mail.inbound.host' => null, 'comms.mail.inbound.username' => null]);
    $this->artisan('comms:poll-inbound')->expectsOutputToContain(__('comms_channels.commands.inbound_not_configured'))->assertSuccessful();
});
