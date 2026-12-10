<?php

use App\Enums\Support\MessageAuthorType;
use App\Enums\Support\TicketStatus;
use App\Livewire\Support\PortalReplyForm;
use App\Models\Support\Ticket;
use App\Services\Support\Data\MessageData;
use App\Services\Support\Portal\AccessTokenService;
use App\Services\Support\TicketService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Support\Portal\PortalTestHelpers;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    // Ekler gerçek diske yazılmaz; geliştirme dosyalarıyla çakışma olmaz.
    Storage::fake(config('support.disk'));
    $this->queue = SupportTestHelpers::defaultQueue();
    $this->agent = SupportTestHelpers::agentIn($this->queue);
    SupportTestHelpers::recordNotifications();
    [$this->ticket, $this->token] = PortalTestHelpers::ticketWithToken();
});

function replyForm(Ticket $ticket, string $token)
{
    return Livewire::test(PortalReplyForm::class, ['ticket' => $ticket, 'token' => $token]);
}

it('adds the customer reply to the ticket as a requester message', function () {
    replyForm($this->ticket, $this->token)
        ->set('body', 'Hata hâlâ devam ediyor.')
        ->call('reply')
        ->assertHasNoErrors();

    $message = $this->ticket->refresh()->messages()->reorder('id', 'desc')->first();

    expect($message->body_text)->toBe('Hata hâlâ devam ediyor.')
        ->and($message->author_type)->toBe(MessageAuthorType::Requester)
        ->and($message->author_email)->toBe('ada@example.com')
        ->and($this->ticket->message_count)->toBe(2);
});

it('reopens a ticket that was waiting for the customer', function () {
    app(TicketService::class)->reply($this->ticket, new MessageData('Lütfen sürümü yazın'), $this->agent, awaitCustomer: true);
    expect($this->ticket->refresh()->status)->toBe(TicketStatus::Pending);

    replyForm($this->ticket, $this->token)->set('body', 'Sürüm 1.4.2')->call('reply');

    expect($this->ticket->refresh()->status)->toBe(TicketStatus::Open);
});

it('requires a body and limits its length', function () {
    replyForm($this->ticket, $this->token)->call('reply')->assertHasErrors('body');
    replyForm($this->ticket, $this->token)->set('body', str_repeat('a', config('support.portal.body_max_length') + 1))->call('reply')->assertHasErrors('body');
});

it('stores reply attachments privately', function () {
    replyForm($this->ticket, $this->token)
        ->set('attachments', [UploadedFile::fake()->createWithContent('log.txt', 'satir')])
        ->set('body', 'Günlük ekte.')
        ->call('reply');

    $message = $this->ticket->refresh()->messages()->reorder('id', 'desc')->first();
    expect($message->getMedia('attachments'))->toHaveCount(1)->and($message->getFirstMedia('attachments')->disk)->toBe(config('support.disk'));
});

it('re-checks the token on every action so a revoked link stops working mid-session', function () {
    $component = replyForm($this->ticket, $this->token);
    app(AccessTokenService::class)->revokeForTicket($this->ticket);

    $component->set('body', 'Merhaba')->call('reply');

    expect($this->ticket->refresh()->message_count)->toBe(1);
});

it('refuses to mount for a token that belongs to another ticket', function () {
    [, $otherToken] = PortalTestHelpers::ticketWithToken('bob@example.com');

    replyForm($this->ticket, $otherToken)->assertForbidden();
});

it('makes closed tickets read-only', function () {
    $tickets = app(TicketService::class);
    $tickets->resolve($this->ticket);
    $tickets->close($this->ticket->refresh());

    replyForm($this->ticket->refresh(), $this->token)
        ->set('body', 'Geç kaldım')
        ->call('reply')
        ->assertHasErrors('body');

    expect($this->ticket->refresh()->message_count)->toBe(1);
});

it('lets the customer mark the ticket resolved', function () {
    replyForm($this->ticket, $this->token)->call('markResolved')->assertHasNoErrors();

    expect($this->ticket->refresh()->status)->toBe(TicketStatus::Resolved);
});

it('limits replies per ticket per hour', function () {
    config(['support.portal.limits.reply_per_ticket_hour' => 2]);
    $component = replyForm($this->ticket, $this->token);

    foreach (['bir', 'iki'] as $text) {
        $component->set('body', $text.' mesaj')->call('reply')->assertHasNoErrors();
    }

    $component->set('body', 'üçüncü mesaj')->call('reply')->assertHasErrors('body');
    expect($this->ticket->refresh()->message_count)->toBe(3);
});

it('does not render internal notes inside the live component', function () {
    app(TicketService::class)->addNote($this->ticket, 'DAHILI-NOT-METNI', $this->agent);

    replyForm($this->ticket, $this->token)->assertDontSee('DAHILI-NOT-METNI');
});
