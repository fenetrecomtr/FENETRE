<?php

use App\Enums\Support\MessageKind;
use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Filament\Resources\Support\Tickets\Pages\ListTickets;
use App\Filament\Resources\Support\Tickets\Pages\ViewTicket;
use App\Models\Customer;
use App\Models\License;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Support\Data\OpenTicketData;
use App\Services\Support\TicketService;
use App\Services\Users\UserAdministration;
use Filament\Forms\Components\FileUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    SupportTestHelpers::useOfficeWeek();
    $this->queue = SupportTestHelpers::defaultQueue();
    $this->notifications = SupportTestHelpers::recordNotifications();
    $this->agent = SupportTestHelpers::agentIn($this->queue);
    $this->actingAs($this->agent);
});

function panelTicket(array $overrides = []): Ticket
{
    return app(TicketService::class)->open(new OpenTicketData(...[
        'subject' => 'Cannot activate license',
        'body' => 'The activation fails with an error.',
        'requesterName' => 'Ada Lovelace',
        'requesterEmail' => 'ada@example.com',
        'channel' => TicketChannel::WebForm,
        ...$overrides,
    ]));
}

function ticketPage(Ticket $ticket)
{
    return Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()]);
}

it('lists tickets in queue tabs with accurate counts', function () {
    $mine = panelTicket();
    app(TicketService::class)->assign($mine, test()->agent, test()->agent);
    $unassigned = panelTicket(['subject' => 'Second', 'requesterEmail' => 'b@example.com']);
    $unassigned->forceFill(['assignee_id' => null])->save();

    $page = Livewire::test(ListTickets::class);

    $page->assertSuccessful()->assertCanSeeTableRecords([$mine, $unassigned]);

    expect(array_keys($page->instance()->getTabs()))->toContain('mine', 'unassigned', 'sla_risk', 'waiting');

    $page->set('activeTab', 'mine')->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$unassigned]);
    $page->set('activeTab', 'unassigned')->assertCanSeeTableRecords([$unassigned])->assertCanNotSeeTableRecords([$mine]);
});

it('opens a ticket from the panel through the service', function () {
    $customer = Customer::create(['type' => 'organization', 'name' => 'Acme', 'email' => 'acme@example.com', 'locale' => 'en']);

    Livewire::test(ListTickets::class)
        ->callAction('createTicket', [
            'customer_id' => $customer->getKey(),
            'channel' => 'phone',
            'requester_name' => 'Acme Buyer',
            'requester_email' => 'buyer@acme.test',
            'subject' => 'Phone call about renewal',
            'type' => 'question',
            'body' => '<p>Customer called.</p>',
        ])
        ->assertHasNoActionErrors();

    $ticket = Ticket::query()->where('subject', 'Phone call about renewal')->sole();

    expect($ticket->channel)->toBe(TicketChannel::Phone)
        ->and($ticket->customer_id)->toBe($customer->getKey())
        ->and($ticket->messages)->toHaveCount(1)
        ->and($ticket->queue_id)->toBe($this->queue->getKey());
});

it('runs the full agent flow: assign, reply, hold, resolve, close', function () {
    $ticket = panelTicket();

    ticketPage($ticket)
        ->assertSuccessful()
        ->callAction('assign', ['assignee_id' => $this->agent->getKey()])
        ->assertNotified();

    expect($ticket->fresh()->assignee_id)->toBe($this->agent->getKey());

    ticketPage($ticket)
        ->set('reply.mode', 'reply')
        ->set('reply.body', '<p>Please restart the activation.</p>')
        ->call('submitReply', 'pending');

    $ticket->refresh();
    expect($ticket->status)->toBe(TicketStatus::Pending)
        ->and($ticket->first_responded_at)->not->toBeNull()
        ->and($ticket->messages()->where('kind', MessageKind::Reply->value)->count())->toBe(2);

    ticketPage($ticket)->callAction('reopen');
    expect($ticket->fresh()->status)->toBe(TicketStatus::Open);

    ticketPage($ticket)->callAction('resolve');
    expect($ticket->fresh()->status)->toBe(TicketStatus::Resolved);

    ticketPage($ticket)->callAction('close');
    expect($ticket->fresh()->status)->toBe(TicketStatus::Closed);

    ticketPage($ticket)->assertActionHidden('reopen')->assertActionHidden('mark_pending');
});

it('keeps internal notes out of the customer-visible replies', function () {
    $ticket = panelTicket();

    ticketPage($ticket)
        ->set('reply.mode', 'note')
        ->set('reply.body', '<p>Customer is a VIP.</p>')
        ->call('submitReply', 'note');

    $ticket->refresh();
    expect($ticket->messages()->where('kind', MessageKind::Note->value)->count())->toBe(1)
        ->and($ticket->first_responded_at)->toBeNull()
        ->and($ticket->publicMessages()->count())->toBe(1);
});

it('warns instead of sending when the ticket changed while the agent was writing', function () {
    $ticket = panelTicket();

    $page = ticketPage($ticket);
    app(TicketService::class)->changePriority($ticket, TicketPriority::High, $this->agent);

    $page->set('reply.mode', 'reply')->set('reply.body', '<p>Draft</p>')->call('submitReply', 'send')->assertNotified(__('support_panel.composer.version_conflict'));

    expect($ticket->fresh()->messages()->count())->toBe(1);

    $page->call('submitReply', 'send');
    expect($ticket->fresh()->messages()->count())->toBe(2);
});

it('rejects dangerous attachments before anything is sent', function () {
    $ticket = panelTicket();
    $file = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');

    ticketPage($ticket)
        ->set('reply.mode', 'reply')
        ->set('reply.body', '<p>See file</p>')
        ->set('reply.attachments', [$file])
        ->call('submitReply', 'send')
        ->assertNotified(__('support_panel.composer.attachment_rejected'));

    expect($ticket->fresh()->messages()->count())->toBe(1);
});

it('merges tickets and moves the conversation to the target', function () {
    $source = panelTicket();
    $target = panelTicket(['subject' => 'Target', 'requesterEmail' => 'ada@example.com']);

    ticketPage($source)->callAction('merge', ['target_id' => $target->getKey()]);

    expect($source->fresh()->status)->toBe(TicketStatus::Merged)
        ->and($target->fresh()->messages()->where('author_type', 'requester')->count())->toBe(2);
});

it('marks spam, trashes closed tickets and restores them', function () {
    $ticket = panelTicket();

    ticketPage($ticket)->callAction('toggleSpam');
    expect($ticket->fresh()->is_spam)->toBeTrue();

    ticketPage($ticket)->callAction('softDelete');
    expect(Ticket::query()->find($ticket->getKey()))->toBeNull();

    ticketPage($ticket)->callAction('restoreTicket');
    expect(Ticket::query()->find($ticket->getKey()))->not->toBeNull();
});

it('offers only the status transitions the state machine allows', function () {
    $ticket = panelTicket();
    ticketPage($ticket)->assertActionVisible('resolve');

    app(TicketService::class)->resolve($ticket, $this->agent);
    app(TicketService::class)->close($ticket, $this->agent);

    // Kapalı (kalıcı) bilette hiçbir durum geçişi sunulmaz.
    ticketPage($ticket)->assertActionHidden('resolve')->assertActionHidden('reopen')->assertActionHidden('close');
});

it('applies bulk actions through the service and reports the result', function () {
    $tickets = collect(range(1, 3))->map(fn (int $i): Ticket => panelTicket(['subject' => "Bulk {$i}", 'requesterEmail' => "bulk{$i}@example.com"]));

    Livewire::test(ListTickets::class)
        ->callTableBulkAction('assign', $tickets, ['assignee_id' => $this->agent->getKey()])
        ->assertNotified();

    expect(Ticket::query()->whereIn('id', $tickets->pluck('id'))->where('assignee_id', $this->agent->getKey())->count())->toBe(3);

    Livewire::test(ListTickets::class)
        ->callTableBulkAction('changePriority', $tickets, ['priority' => 'urgent']);

    expect(Ticket::query()->whereIn('id', $tickets->pluck('id'))->where('priority', 'urgent')->count())->toBe(3);
});

it('does not let a viewer change tickets', function () {
    $ticket = panelTicket();
    $this->actingAs(User::factory()->viewer()->create());

    ticketPage($ticket)->assertSuccessful()->assertActionHidden('assign')->assertActionHidden('resolve')->assertActionHidden('merge');
});

it('forbids the ticket screen to roles without ticket access', function () {
    $ticket = panelTicket();
    $this->actingAs(User::factory()->editor()->create());

    Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()])->assertForbidden();
});

it('never reveals the full license key or hidden context sections', function () {
    $ticket = panelTicket();
    $license = License::factory()->create();
    Ticket::query()->whereKey($ticket->getKey())->update(['license_id' => $license->getKey()]);

    $html = ticketPage($ticket)->assertSuccessful()->html();

    // Lisans bağlamı yalnız maskeli ipucuyla görünür; ham anahtar ve özeti sayfaya girmez.
    expect($html)->toContain($license->key_hint)
        ->not->toContain($license->key)
        ->not->toContain($license->key_hash);
});

it('loads the list without per-row queries', function () {
    Ticket::factory()->count(5)->create(['assignee_id' => $this->agent->getKey()]);

    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::test(ListTickets::class)->assertSuccessful();

        return count(DB::getQueryLog());
    };

    $small = $count();
    Ticket::factory()->count(15)->create(['assignee_id' => $this->agent->getKey()]);
    $large = $count();

    expect($large)->toBeLessThanOrEqual($small + 2);
});

it('refuses a tampered attachment path that does not trace back to a temporary upload', function () {
    $page = ticketPage(panelTicket())->set('reply.attachments', ['x' => 'backups/db-dump.sql.gz']);

    $files = $page->instance()->callSchemaComponentMethod('replyComposer.attachments', 'getUploadedFiles');

    $upload = collect($page->instance()->getSchema('replyComposer')->getFlatComponents(withHidden: true))
        ->first(fn (mixed $component): bool => $component instanceof FileUpload);

    expect($files)->toBe(['x' => null])
        ->and($upload?->shouldPreventFilePathTampering())->toBeTrue()
        ->and($upload->isFilePathAuthorized('backups/db-dump.sql.gz'))->toBeFalse();
});

it('returns the open tickets of a deleted user to the unassigned queue', function () {
    $ticket = panelTicket();
    app(TicketService::class)->assign($ticket, test()->agent, test()->agent);
    $owner = User::factory()->owner()->create();
    $this->actingAs($owner);

    app(UserAdministration::class)->delete(test()->agent);

    expect($ticket->refresh()->assignee_id)->toBeNull()
        ->and(Ticket::query()->unassigned()->whereKey($ticket->getKey())->exists())->toBeTrue();
});
