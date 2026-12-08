<?php

use App\Enums\Support\InboundOutcome;
use App\Models\Support\SupportMessage;
use App\Services\Support\Inbound\InboundEmailProcessor;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Support\Inbound\InboundTestHelpers as Mail;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    Storage::fake('support');
    Storage::fake('support_raw');
    SupportTestHelpers::recordNotifications();
    $this->mailbox = Mail::mailbox();
    $this->processor = app(InboundEmailProcessor::class);
    $this->ticket = $this->processor->process($this->mailbox, Mail::authenticated(Mail::fixture('plain_new_ticket.eml')))->ticket;
});

/** Talep sahibinin adresiyle, konu jetonu taşıyan ama ileti kimliği bilinmeyen yanıt. */
function subjectTokenReply(object $test, ?string $authHeader): InboundOutcome
{
    $raw = Mail::fixture('reply_with_quote.eml', ['IN_REPLY_TO' => 'unknown-id@nowhere.example', 'TICKET_NO' => $test->ticket->ticket_no, 'FROM' => 'Deniz <deniz@customer.example.test>']);
    $raw = $authHeader === null ? $raw : "Authentication-Results: {$authHeader}\r\n".$raw;

    return $test->processor->process($test->mailbox, $raw)->outcome;
}

it('does not match by subject token when the sender has no authentication header', function () {
    expect(subjectTokenReply($this, null))->toBe(InboundOutcome::TicketCreated);
    expect($this->ticket->refresh()->message_count)->toBe(1);
});

it('does not match by subject token for an spf pass that is not aligned with From', function () {
    expect(subjectTokenReply($this, 'mx.desk.example.net; spf=pass smtp.mailfrom=bounce@attacker.test'))->toBe(InboundOutcome::TicketCreated);
});

it('does not match by subject token when dmarc failed', function () {
    expect(subjectTokenReply($this, 'mx.desk.example.net; dmarc=fail'))->toBe(InboundOutcome::TicketCreated);
});

it('matches by subject token when the sender is aligned-authenticated', function () {
    expect(subjectTokenReply($this, 'mx.desk.example.net; dmarc=pass header.from=customer.example.test'))->toBe(InboundOutcome::ReplyAdded);
    expect($this->ticket->refresh()->message_count)->toBe(2);
});

it('still threads by a known Message-ID without an authentication header (unguessable id)', function () {
    $raw = Mail::fixture('reply_with_quote.eml', ['IN_REPLY_TO' => 'plain-1@customer.example.test', 'TICKET_NO' => 'TKT-2026-999999', 'FROM' => 'Deniz <deniz@customer.example.test>']);

    expect($this->processor->process($this->mailbox, $raw)->outcome)->toBe(InboundOutcome::ReplyAdded);
});

it('leaves a note on the new ticket when a subject-token match was refused', function () {
    $raw = Mail::fixture('reply_with_quote.eml', ['IN_REPLY_TO' => 'unknown-id@nowhere.example', 'TICKET_NO' => $this->ticket->ticket_no, 'FROM' => 'Deniz <deniz@customer.example.test>']);
    $created = $this->processor->process($this->mailbox, $raw)->ticket;

    expect(SupportMessage::query()->where('ticket_id', $created->getKey())->where('kind', 'note')->value('body_text'))->toContain($this->ticket->ticket_no);
});

it('adds Cc followers only for an authenticated requester', function () {
    // beforeEach talebi kimliği doğrulanmış gönderenle açtı: Cc izleyici olur.
    expect($this->ticket->followers()->pluck('email')->all())->toBe(['colleague@customer.example.test']);

    $raw = str_replace('plain-1@', 'plain-2@', Mail::fixture('plain_new_ticket.eml'));
    $raw = str_replace('colleague@customer', 'victim@customer', $raw);
    $second = $this->processor->process($this->mailbox, $raw)->ticket;

    expect($second->followers()->count())->toBe(0)
        ->and($second->sender_verified)->toBeFalse();
});

it('confines Cc followers to the ticket an authenticated sender opened', function () {
    $raw = Mail::authenticated(str_replace(['plain-1@', 'deniz@customer.example.test'], ['plain-3@', 'mallory@attacker.test'], Mail::fixture('plain_new_ticket.eml')), 'dmarc=pass header.from=attacker.test');
    $ticket = $this->processor->process($this->mailbox, $raw)->ticket;

    // Doğrulanmış saldırgan kendi talebine kurban adresini Cc eder; kurban bu talebin gönderen yetkilisi olur ama yalnız kendi talebine.
    expect($ticket->requester_email)->toBe('mallory@attacker.test')
        ->and($ticket->followers()->pluck('email')->all())->toBe(['colleague@customer.example.test'])
        ->and($this->ticket->refresh()->followers()->count())->toBe(1);
});
