<?php

use App\Enums\Support\InboundOutcome;
use App\Enums\Support\TicketChannel;
use App\Filament\Pages\Support\Reports\SupportReports;
use App\Livewire\Support\TicketForm;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Support\Inbound\InboundEmailProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Support\Inbound\InboundTestHelpers as Mail;
use Tests\Feature\Support\SupportTestHelpers;
use Tests\TestCase;

/*
| Kabul: destek sistemi (fenetrecomtr.md §3.7). Kanallar: e-posta, web formu (portal) ve ERP; SLA hedefleri;
| temsilci paneli ve raporlar.
*/

uses(TestCase::class, RefreshDatabase::class);

/** Portal formunu doldurup bekleme tuzağını aşarak gönderir; açılan bileti döndürür. */
function acceptancePortalTicket(string $subject): Ticket
{
    SupportTestHelpers::defaultQueue();
    $form = Livewire::test(TicketForm::class)->set([
        'name' => 'Portal User',
        'email' => 'portal@example.com',
        'subject' => $subject,
        'body' => 'Activation fails with an error message; please advise.',
        'consent' => true,
    ]);

    Carbon::setTestNow(now()->addSeconds(10));
    $form->call('submit')->assertHasNoErrors();

    return Ticket::query()->sole();
}

beforeEach(function () {
    Storage::fake('support');
    Storage::fake('support_raw');
    SupportTestHelpers::useOfficeWeek();
    SupportTestHelpers::recordNotifications();
    Carbon::setTestNow('2026-12-07 07:00:00');
});

afterEach(fn () => Carbon::setTestNow());

it('[SU1] opens a ticket from an inbound e-mail and links the reply to the same ticket', function () {
    $mailbox = Mail::mailbox();

    $result = app(InboundEmailProcessor::class)->process($mailbox, Mail::fixture('plain_new_ticket.eml'));

    expect($result->outcome)->toBe(InboundOutcome::TicketCreated)
        ->and($result->ticket->channel)->toBe(TicketChannel::Email)
        ->and($result->ticket->queue_id)->toBe($mailbox->queue_id);

    // İşlenen ham ileti saklanır; aynı ileti ikinci bilet açmaz (tekrar koruması).
    $again = app(InboundEmailProcessor::class)->process($mailbox, Mail::fixture('plain_new_ticket.eml'));
    expect(Ticket::query()->count())->toBe(1)->and($again->outcome)->not->toBe(InboundOutcome::TicketCreated);
});

it('[SU2] opens a ticket from the public support portal form', function () {
    $ticket = acceptancePortalTicket('Cannot activate');

    expect($ticket->channel)->toBe(TicketChannel::WebForm);
    $this->get(route('support.portal.received', ['ref' => $ticket->public_id]))->assertOk();
});

it('[SU3] opens a ticket bound to the license from the ERP installation', function () {
    SupportTestHelpers::defaultQueue();
    $license = License::factory()->create();
    $activation = LicenseActivation::factory()->create(['license_id' => $license->getKey(), 'domain' => 'erp.customer.example.test']);

    $response = $this->postJson('/api/support/v1/tickets', [
        'key' => $license->key,
        'domain' => $activation->domain,
        'subject' => 'PDF export fails',
        'message' => 'Invoice PDF export raises an error.',
        'contact_name' => 'Erp User',
        'contact_email' => 'erp.user@customer.example.test',
    ])->assertCreated();

    $ticket = Ticket::query()->where('public_id', $response->json('ticket.public_id'))->firstOrFail();
    expect($ticket->channel)->toBe(TicketChannel::Erp)->and($ticket->license_id)->toBe($license->getKey());

    // Anahtar/alan adı eşleşmezse bilet açılmaz.
    $this->postJson('/api/support/v1/tickets', [
        'key' => $license->key, 'domain' => 'unknown.example.test', 'subject' => 'x', 'message' => 'y',
        'contact_name' => 'n', 'contact_email' => 'n@example.test',
    ])->assertStatus(403);
});

it('[SU4] computes SLA due dates from business hours and exposes agent reports', function () {
    $ticket = acceptancePortalTicket('SLA check');

    expect($ticket->first_response_due_at)->not->toBeNull()
        ->and($ticket->resolution_due_at)->not->toBeNull()
        ->and($ticket->resolution_due_at->greaterThan($ticket->first_response_due_at))->toBeTrue();

    $this->actingAs(User::factory()->support()->create());
    expect(SupportReports::canAccess())->toBeTrue();
    $this->get('/admin/support/tickets')->assertOk();
    $this->get('/admin/support/sla-policies')->assertOk();
});
