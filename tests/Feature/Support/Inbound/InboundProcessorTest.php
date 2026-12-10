<?php

use App\Enums\Support\InboundOutcome;
use App\Enums\Support\MessageKind;
use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketStatus;
use App\Models\Support\BlockedSender;
use App\Models\Support\InboundEmail;
use App\Models\Support\SupportMessage;
use App\Models\Support\SupportQueue;
use App\Models\Support\Ticket;
use App\Services\Support\Data\MessageData;
use App\Services\Support\Inbound\InboundEmailProcessor;
use App\Services\Support\TicketService;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Support\Inbound\InboundTestHelpers as Mail;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    Storage::fake('support');
    Storage::fake('support_raw');
    SupportTestHelpers::recordNotifications();
    $this->mailbox = Mail::mailbox();
    $this->processor = app(InboundEmailProcessor::class);
});

it('opens a ticket from a plain email, decodes headers and stores the raw message', function () {
    $result = $this->processor->process($this->mailbox, Mail::authenticated(Mail::fixture('plain_new_ticket.eml')));

    expect($result->outcome)->toBe(InboundOutcome::TicketCreated);

    $ticket = $result->ticket;
    expect($ticket->channel)->toBe(TicketChannel::Email)
        ->and($ticket->requester_email)->toBe('deniz@customer.example.test')
        ->and($ticket->requester_name)->toBe('Deniz Kaya')
        ->and($ticket->subject)->toBe('Fatura sorunu')
        ->and($ticket->queue_id)->toBe($this->mailbox->queue_id);

    expect($ticket->followers()->pluck('email')->all())->toBe(['colleague@customer.example.test']);

    $row = $result->email;
    expect($row->message_id)->toBe('plain-1@customer.example.test')->and($row->ticket_id)->toBe($ticket->getKey());
    Storage::disk('support_raw')->assertExists($row->raw_path);
});

it('parses multipart messages, decodes MIME words and saves safe attachments under their original name', function () {
    $result = $this->processor->process($this->mailbox, Mail::fixture('multipart_attachment.eml'));

    $ticket = $result->ticket;
    expect($result->outcome)->toBe(InboundOutcome::TicketCreated)
        ->and($ticket->subject)->toBe('Kurulum hatası')
        ->and($ticket->requester_name)->toBe('Ayşe Yılmaz')
        ->and($ticket->requester_email)->toBe('ayse@example.test');

    $first = $ticket->messages()->where('kind', MessageKind::Reply->value)->firstOrFail();
    expect($first->body_text)->toContain('kurulum sırasında hata alıyorum');
    expect($first->body_html)->not->toContain('<script')->and($first->body_html)->toContain('Merhaba');

    // PNG kabul edilir, setup.exe reddedilir ve iç nota yazılır.
    expect($first->getMedia('attachments')->pluck('file_name')->all())->toBe(['hata.png']);

    $note = SupportMessage::query()->where('ticket_id', $ticket->getKey())->where('kind', MessageKind::Note->value)->firstOrFail();
    expect($note->body_text)->toContain('setup.exe');
});

it('rejects double extensions, mismatching content and path traversal names', function () {
    $result = $this->processor->process($this->mailbox, Mail::fixture('dangerous_attachments.eml'));

    $first = $result->ticket->messages()->where('kind', MessageKind::Reply->value)->firstOrFail();
    expect($first->getMedia('attachments'))->toHaveCount(0);

    $note = SupportMessage::query()->where('ticket_id', $result->ticket->getKey())->where('kind', MessageKind::Note->value)->firstOrFail();
    expect($note->body_text)->toContain('invoice.php.jpg')->toContain('notes.png')->toContain('payload.zip')
        ->not->toContain('../');
});

it('sanitizes html-only messages into text and safe html', function () {
    $result = $this->processor->process($this->mailbox, Mail::fixture('html_only.eml'));

    $message = $result->ticket->messages()->firstOrFail();
    expect($message->body_text)->toContain('layout is broken')
        ->and($message->body_html)->not->toContain('<script')->not->toContain('<img')->not->toContain('tracker.example.test');
});

it('adds a reply to the ticket matched by In-Reply-To, trims the quoted history and reopens it', function () {
    $opened = $this->processor->process($this->mailbox, Mail::fixture('plain_new_ticket.eml'));
    $ticket = $opened->ticket;

    // Giden e-posta kimliği: ajan yanıtının Message-ID değeri.
    $agent = SupportTestHelpers::agentIn($this->mailbox->queue);
    $reply = app(TicketService::class)->reply($ticket, new MessageData(body: 'Kontrol ediyoruz.', emailMessageId: 'out-1.support@desk.example.net'), $agent, awaitCustomer: true);
    expect($ticket->refresh()->status)->toBe(TicketStatus::Pending);

    $raw = Mail::fixture('reply_with_quote.eml', ['IN_REPLY_TO' => 'out-1.support@desk.example.net', 'TICKET_NO' => $ticket->ticket_no, 'FROM' => 'Deniz <deniz@customer.example.test>']);
    $result = $this->processor->process($this->mailbox, $raw);

    expect($result->outcome)->toBe(InboundOutcome::ReplyAdded)
        ->and($result->ticket->getKey())->toBe($ticket->getKey())
        ->and($ticket->refresh()->status)->toBe(TicketStatus::Open);

    $inbound = SupportMessage::query()->where('email_message_id', 'reply-1@customer.example.test')->firstOrFail();
    expect($inbound->body_text)->toBe('Teşekkürler, sorun çözüldü.')->not->toContain('Eski geçmiş');
    expect(Ticket::query()->count())->toBe(1);
    expect($reply->email_message_id)->toBe('out-1.support@desk.example.net');
});

it('matches by subject token but refuses to inject a message from an unrelated sender', function () {
    $ticket = $this->processor->process($this->mailbox, Mail::fixture('plain_new_ticket.eml'))->ticket;

    $raw = Mail::fixture('reply_with_quote.eml', ['IN_REPLY_TO' => 'unknown-id@nowhere.example', 'TICKET_NO' => $ticket->ticket_no, 'FROM' => 'Mallory <mallory@attacker.example.test>']);
    $result = $this->processor->process($this->mailbox, $raw);

    expect($result->outcome)->toBe(InboundOutcome::TicketCreated)
        ->and($result->ticket->getKey())->not->toBe($ticket->getKey());

    $note = SupportMessage::query()->where('ticket_id', $result->ticket->getKey())->where('kind', MessageKind::Note->value)->first();
    expect($note?->body_text)->toContain($ticket->ticket_no);

    // Özgün talebe hiçbir şey eklenmedi.
    expect($ticket->refresh()->message_count)->toBe(1);
});

it('lets a follower reply into the ticket by subject token', function () {
    $ticket = $this->processor->process($this->mailbox, Mail::authenticated(Mail::fixture('plain_new_ticket.eml')))->ticket;

    $raw = Mail::authenticated(Mail::fixture('reply_with_quote.eml', ['IN_REPLY_TO' => 'unknown-id@nowhere.example', 'TICKET_NO' => $ticket->ticket_no, 'FROM' => 'Colleague <colleague@customer.example.test>']));
    $result = $this->processor->process($this->mailbox, $raw);

    expect($result->outcome)->toBe(InboundOutcome::ReplyAdded)->and($result->ticket->getKey())->toBe($ticket->getKey());
});

it('ignores automatic replies and bounces without creating tickets', function (string $fixture) {
    $result = $this->processor->process($this->mailbox, Mail::fixture($fixture));

    expect($result->outcome)->toBe(InboundOutcome::IgnoredAuto)->and(Ticket::query()->count())->toBe(0);
    expect(InboundEmail::query()->count())->toBe(1);
})->with(['auto_reply.eml', 'bounce_report.eml']);

it('breaks loops from our own mailbox address', function () {
    $result = $this->processor->process($this->mailbox, Mail::fixture('own_address.eml'));

    expect($result->outcome)->toBe(InboundOutcome::IgnoredLoop)->and(Ticket::query()->count())->toBe(0);
});

it('treats an excessive sender burst as flooding', function () {
    config(['support.inbound.flood_limit_per_hour' => 2]);
    // Sabit ileti tarihi (09:00 UTC) son-bir-saat penceresinde kalsın diye saat sabitlenir.
    $this->travelTo(Carbon\Carbon::parse('2026-12-03 09:30:00 UTC'));

    foreach (range(1, 2) as $n) {
        $raw = str_replace('plain-1@', "flood-{$n}@", Mail::fixture('plain_new_ticket.eml'));
        expect($this->processor->process($this->mailbox, $raw)->outcome)->toBe(InboundOutcome::TicketCreated);
    }

    $third = str_replace('plain-1@', 'flood-3@', Mail::fixture('plain_new_ticket.eml'));
    expect($this->processor->process($this->mailbox, $third)->outcome)->toBe(InboundOutcome::IgnoredLoop);
});

it('rejects blocked senders but still logs them', function () {
    (new BlockedSender)->forceFill(['type' => 'domain', 'value' => 'customer.example.test'])->save();

    $result = $this->processor->process($this->mailbox, Mail::fixture('plain_new_ticket.eml'));

    expect($result->outcome)->toBe(InboundOutcome::Blocked)->and(Ticket::query()->count())->toBe(0);
});

it('does not process the same message twice', function () {
    $raw = Mail::fixture('plain_new_ticket.eml');
    $this->processor->process($this->mailbox, $raw);

    expect($this->processor->process($this->mailbox, $raw)->outcome)->toBe(InboundOutcome::Duplicate)
        ->and(Ticket::query()->count())->toBe(1)
        ->and(InboundEmail::query()->count())->toBe(1);
});

it('logs unparsable and oversized messages as failed without throwing', function () {
    $garbage = $this->processor->process($this->mailbox, 'not an email at all');
    expect($garbage->outcome)->toBe(InboundOutcome::Failed);

    config(['support.inbound.max_raw_bytes' => 50]);
    $big = $this->processor->process($this->mailbox, Mail::fixture('plain_new_ticket.eml'));
    expect($big->outcome)->toBe(InboundOutcome::Failed)->and($big->email->error)->toBe('message_too_large');
});

it('routes by recipient alias to that mailbox queue', function () {
    $other = SupportQueue::factory()->create();
    $alias = Mail::mailbox($other, 'billing@desk.example.net');
    $raw = str_replace('To: help@desk.example.net', 'To: billing@desk.example.net', Mail::fixture('plain_new_ticket.eml'));

    $result = $this->processor->process($this->mailbox, $raw);

    expect($result->ticket->queue_id)->toBe($alias->queue_id)->and($result->email->mailbox_id)->toBe($alias->getKey());
});
