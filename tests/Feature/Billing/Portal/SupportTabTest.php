<?php

use App\Enums\Support\MessageDirection;
use App\Enums\Support\MessageKind;
use App\Enums\Support\TicketStatus;
use App\Models\CustomerAccount;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\Support\SupportTestHelpers;
use Tests\Support\Accounts;

/*
| Müşteri alanının Destek sekmesi: kendi talepleri, yeni talep, yazışma, yanıt, çözüldü işareti ve ekler. Başkasının talebi
| bulunamayan ile aynı yanıtı verir.
*/

beforeEach(function (): void {
    SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
    $this->customer = Accounts::customer(['email' => 'sahip@example.com']);
    $this->account = CustomerAccount::factory()->forCustomer($this->customer)->create(['email' => 'sahip@example.com']);
    Accounts::actingAs($this, $this->account);
});

/** Müşteriye bağlı bir talep ve müşteriye açık ilk iletisi. */
function ownTicket(object $test, array $attributes = []): Ticket
{
    $ticket = Ticket::factory()->create(['customer_id' => $test->customer->getKey(), 'requester_email' => 'sahip@example.com', ...$attributes]);
    SupportMessage::factory()->create(['ticket_id' => $ticket->getKey(), 'body_text' => 'İlk ileti metni']);

    return $ticket;
}

it('lists only the customer\'s own tickets, newest activity first', function (): void {
    $older = ownTicket($this, ['subject' => 'Eski konu', 'last_activity_at' => now()->subDay()]);
    $newer = ownTicket($this, ['subject' => 'Yeni konu', 'last_activity_at' => now()]);
    $byEmail = Ticket::factory()->create(['subject' => 'E-postayla açılan', 'requester_email' => 'sahip@example.com']);
    $foreign = Ticket::factory()->create(['subject' => 'Başkasının konusu']);
    $spam = Ticket::factory()->spam()->create(['subject' => 'Gürültü', 'customer_id' => $this->customer->getKey()]);

    $html = (string) $this->get(Accounts::area('support'))->assertOk()->getContent();

    expect($html)->toContain('Yeni konu')->toContain('Eski konu')->toContain('E-postayla açılan')
        ->not->toContain('Başkasının konusu')->not->toContain('Gürültü')
        ->and(strpos($html, 'Yeni konu'))->toBeLessThan(strpos($html, 'Eski konu'))
        ->and($html)->toContain(Accounts::area('support-ticket', params: ['ticket' => $newer->public_id]));
});

it('shows an empty state with a way to open a request', function (): void {
    $this->get(Accounts::area('support'))->assertOk()
        ->assertSee(__('site_customer_area.support.empty_title'))
        ->assertSee(Accounts::area('support-new'), false);
});

it('opens a request as the signed-in customer and links it to the customer record', function (): void {
    $this->post(Accounts::area('support-new'), [
        'type' => 'question', 'subject' => 'Lisans etkinleşmiyor', 'body' => 'Lisans anahtarını girince hata alıyorum.', 'submission' => (string) Str::ulid(),
    ])->assertRedirect();

    $ticket = Ticket::query()->where('subject', 'Lisans etkinleşmiyor')->firstOrFail();

    expect($ticket->customer_id)->toBe($this->customer->getKey())
        ->and($ticket->requester_email)->toBe('sahip@example.com')
        ->and($ticket->requester_name)->toBe($this->account->name)
        ->and($ticket->sender_verified)->toBeTrue()
        ->and($ticket->status)->toBe(TicketStatus::New)
        ->and($ticket->ticket_no)->not->toBe('');

    $this->get(Accounts::area('support-ticket', params: ['ticket' => $ticket->public_id]))->assertOk()
        ->assertSee('Lisans anahtarını girince hata alıyorum.');
});

it('does not open a second request when the same form is submitted twice', function (): void {
    $payload = ['type' => 'question', 'subject' => 'Çift gönderim', 'body' => 'Aynı form iki kez gönderildi.', 'submission' => (string) Str::ulid()];

    $this->post(Accounts::area('support-new'), $payload)->assertRedirect();
    $this->post(Accounts::area('support-new'), $payload)->assertRedirect();

    expect(Ticket::query()->where('subject', 'Çift gönderim')->count())->toBe(1);
});

it('rejects an incomplete request with field errors and keeps what was typed', function (): void {
    $this->from(Accounts::area('support-new'))
        ->post(Accounts::area('support-new'), ['type' => 'question', 'subject' => 'a', 'body' => 'kısa', 'submission' => (string) Str::ulid()])
        ->assertRedirect(Accounts::area('support-new'))
        ->assertSessionHasErrors(['subject', 'body'])
        ->assertSessionHasInput('subject', 'a');

    expect(Ticket::query()->count())->toBe(0);
});

it('stores an attachment of a new request on the first message', function (): void {
    Storage::fake('local');

    $this->post(Accounts::area('support-new'), [
        'type' => 'incident', 'subject' => 'Ek ile talep', 'body' => 'Ekran görüntüsü ektedir, lütfen bakın.', 'submission' => (string) Str::ulid(),
        'attachments' => [UploadedFile::fake()->image('ekran.png', 40, 40)],
    ])->assertRedirect();

    $ticket = Ticket::query()->where('subject', 'Ek ile talep')->firstOrFail();

    expect($ticket->messages()->first()->getMedia('attachments'))->toHaveCount(1);
});

it('shows the conversation of an own ticket and nothing internal', function (): void {
    $ticket = ownTicket($this);
    SupportMessage::factory()->create(['ticket_id' => $ticket->getKey(), 'kind' => MessageKind::Note, 'direction' => MessageDirection::Outbound, 'body_text' => 'İÇ NOT GİZLİ']);
    SupportMessage::factory()->create(['ticket_id' => $ticket->getKey(), 'direction' => MessageDirection::Outbound, 'body_text' => 'Ekipten yanıt metni']);

    $this->get(Accounts::area('support-ticket', params: ['ticket' => $ticket->public_id]))->assertOk()
        ->assertSee('İlk ileti metni')->assertSee('Ekipten yanıt metni')
        ->assertDontSee('İÇ NOT GİZLİ')
        ->assertSee($ticket->ticket_no);
});

it('answers another customer\'s ticket like a missing one', function (): void {
    $foreign = Ticket::factory()->create();

    foreach ([
        ['get', Accounts::area('support-ticket', params: ['ticket' => $foreign->public_id])],
        ['post', Accounts::area('support-reply', params: ['ticket' => $foreign->public_id])],
        ['post', Accounts::area('support-resolve', params: ['ticket' => $foreign->public_id])],
        ['get', Accounts::area('support-ticket', params: ['ticket' => (string) Str::ulid()])],
    ] as [$method, $url]) {
        $this->{$method}($url, $method === 'post' ? ['body' => 'Deneme yanıtı'] : [])->assertNotFound();
    }

    expect($foreign->messages()->count())->toBe(0);
});

it('lets the customer reply and writes the message through the ticket service', function (): void {
    $ticket = ownTicket($this, ['status' => TicketStatus::Pending]);

    $this->post(Accounts::area('support-reply', params: ['ticket' => $ticket->public_id]), ['body' => 'Sorunu şöyle çözdüm, teşekkürler.'])
        ->assertRedirect(Accounts::area('support-ticket', params: ['ticket' => $ticket->public_id]))
        ->assertSessionHas('notice');

    $last = SupportMessage::query()->where('ticket_id', $ticket->getKey())->latest('id')->first();

    expect($last->body_text)->toBe('Sorunu şöyle çözdüm, teşekkürler.')
        ->and($last->direction)->toBe(MessageDirection::Inbound);
});

it('refuses a reply with no text and a reply to a closed ticket', function (): void {
    $open = ownTicket($this);
    $closed = ownTicket($this, ['status' => TicketStatus::Closed]);

    $this->from(Accounts::area('support-ticket', params: ['ticket' => $open->public_id]))
        ->post(Accounts::area('support-reply', params: ['ticket' => $open->public_id]), ['body' => ''])
        ->assertSessionHasErrors('body');

    $this->post(Accounts::area('support-reply', params: ['ticket' => $closed->public_id]), ['body' => 'Kapalı talebe yanıt'])
        ->assertSessionHasErrors('body');

    $this->get(Accounts::area('support-ticket', params: ['ticket' => $closed->public_id]))->assertOk()
        ->assertSee(__('support_portal.ticket.read_only'))
        ->assertDontSee('name="body"', false);
});

it('lets the customer mark an answered ticket as resolved', function (): void {
    $ticket = ownTicket($this, ['status' => TicketStatus::Pending]);

    $this->post(Accounts::area('support-resolve', params: ['ticket' => $ticket->public_id]))
        ->assertRedirect(Accounts::area('support-ticket', params: ['ticket' => $ticket->public_id]))
        ->assertSessionHas('notice');

    expect($ticket->refresh()->status)->toBe(TicketStatus::Resolved);
});

it('serves an attachment only of the customer\'s own ticket, as a download that cannot run', function (): void {
    Storage::fake('local');
    $ticket = ownTicket($this);
    $reply = SupportMessage::factory()->create(['ticket_id' => $ticket->getKey(), 'direction' => MessageDirection::Outbound]);
    $media = $reply->addMedia(UploadedFile::fake()->create('rapor.pdf', 10, 'application/pdf'))->toMediaCollection('attachments');

    $foreignTicket = Ticket::factory()->create();
    $foreignReply = SupportMessage::factory()->create(['ticket_id' => $foreignTicket->getKey(), 'direction' => MessageDirection::Outbound]);
    $foreignMedia = $foreignReply->addMedia(UploadedFile::fake()->create('gizli.pdf', 10, 'application/pdf'))->toMediaCollection('attachments');

    $own = $this->get(Accounts::area('support-file', params: ['ticket' => $ticket->public_id, 'media' => $media->uuid]))->assertOk();
    expect((string) $own->headers->get('Content-Security-Policy'))->toBe('sandbox')
        ->and((string) $own->headers->get('X-Content-Type-Options'))->toBe('nosniff');

    // Başkasının eki, kendi talebinin adresiyle de başkasının adresiyle de istenemez.
    $this->get(Accounts::area('support-file', params: ['ticket' => $ticket->public_id, 'media' => $foreignMedia->uuid]))->assertNotFound();
    $this->get(Accounts::area('support-file', params: ['ticket' => $foreignTicket->public_id, 'media' => $foreignMedia->uuid]))->assertNotFound();
});

it('keeps a redacted message and its attachments out of the page', function (): void {
    $ticket = ownTicket($this);
    SupportMessage::factory()->create(['ticket_id' => $ticket->getKey(), 'direction' => MessageDirection::Outbound, 'body_text' => 'Silinmesi gereken metin', 'redacted_at' => now()]);

    $this->get(Accounts::area('support-ticket', params: ['ticket' => $ticket->public_id]))->assertOk()
        ->assertDontSee('Silinmesi gereken metin');
});

it('guards the support pages like the rest of the area', function (): void {
    $ticket = ownTicket($this);
    app('auth')->guard('customer')->logout();
    $this->flushSession();

    foreach ([Accounts::area('support'), Accounts::area('support-new'), Accounts::area('support-ticket', params: ['ticket' => $ticket->public_id])] as $url) {
        $this->get($url)->assertRedirect(Accounts::url('login', 'tr'));
    }
});

it('serves the tab in every language at its own address and moves other addresses to the account language', function (string $locale): void {
    $account = CustomerAccount::factory()->forCustomer(Accounts::customer(['locale' => $locale]))->create(['locale' => $locale]);

    Accounts::actingAs($this, $account)->get(Accounts::area('support', $locale))->assertOk()
        ->assertSee('<html lang="'.$locale.'"', false)
        ->assertSee(__('site_customer_area.support.title', [], $locale));

    $other = $locale === 'tr' ? 'en' : 'tr';
    $this->get(Accounts::area('support-new', $other))->assertRedirect(Accounts::area('support-new', $locale));
})->with(['tr', 'en', 'de', 'fr', 'nl']);
