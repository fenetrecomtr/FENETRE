<?php

use App\Enums\Support\TicketChannel;
use App\Models\Support\AccessToken;
use App\Models\Support\InboundEmail;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use App\Services\Support\Data\MessageData;
use App\Services\Support\Data\OpenTicketData;
use App\Services\Support\Portal\AccessTokenService;
use App\Services\Support\TicketPrivacyService;
use App\Services\Support\TicketService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    Storage::fake('support');
    Storage::fake('support_raw');
    $this->queue = SupportTestHelpers::defaultQueue();
    $this->agent = SupportTestHelpers::agentIn($this->queue);
    SupportTestHelpers::recordNotifications();
    Carbon::setTestNow('2026-12-07 10:00:00');
});

afterEach(fn () => Carbon::setTestNow());

/** Kapalı talep: istekçi iletisi + ajan yanıtı + ek + izleyici + jeton + günlük satırı. */
function closedTicket(string $email = 'ada@example.com'): Ticket
{
    $service = app(TicketService::class);
    $ticket = $service->open(new OpenTicketData(subject: 'Kişisel konu: Ada', body: 'Telefonum 0555 000 00 00, yardım edin.', requesterName: 'Ada Lovelace', requesterEmail: $email, channel: TicketChannel::WebForm));
    $first = $ticket->messages()->first();
    $first->addMediaFromString('belge')->usingFileName('kimlik.txt')->toMediaCollection('attachments');
    $service->addFollowerEmail($ticket->refresh(), 'friend@example.com');
    $service->reply($ticket->refresh(), new MessageData('Merhaba Ada, bakıyoruz.'), test()->agent);
    app(AccessTokenService::class)->issueForTicket($ticket);
    Storage::disk('support_raw')->put('2026/12/x.eml', 'raw');
    (new InboundEmail)->forceFill(['message_id' => 'm-'.$ticket->getKey(), 'from_email' => $email, 'subject' => 'Kişisel konu', 'outcome' => 'ticket_created', 'ticket_id' => $ticket->getKey(), 'raw_path' => '2026/12/x.eml', 'received_at' => now(), 'created_at' => now()])->save();
    $service->resolve($ticket->refresh());
    $service->close($ticket->refresh());

    return $ticket->refresh();
}

it('anonymizes personal data of a closed ticket but keeps the audit trail', function () {
    $ticket = closedTicket();

    expect(app(TicketPrivacyService::class)->anonymize($ticket, test()->agent))->toBeTrue();

    $ticket->refresh();
    expect($ticket->requester_name)->toBe(__('support.anonymized.name'))
        ->and($ticket->requester_email)->not->toContain('ada')->and($ticket->requester_email)->toEndWith('@anonymized.invalid')
        ->and($ticket->subject)->toBe(__('support.anonymized.subject'))
        ->and($ticket->anonymized_at)->not->toBeNull()
        ->and($ticket->status->value)->toBe('closed');

    $customerMessage = $ticket->messages()->where('direction', 'inbound')->first();
    expect($customerMessage->body_text)->toBe('')->and($customerMessage->body_html)->toBeNull()->and($customerMessage->redacted_at)->not->toBeNull()
        ->and($customerMessage->getMedia('attachments'))->toHaveCount(0)
        ->and($ticket->messages()->count())->toBeGreaterThan(1)
        ->and($ticket->followers()->whereNotNull('email')->count())->toBe(0)
        ->and(AccessToken::query()->where('ticket_id', $ticket->getKey())->count())->toBe(0);

    $inbound = InboundEmail::query()->where('ticket_id', $ticket->getKey())->sole();
    expect($inbound->from_email)->toBe('anonymized')->and($inbound->raw_path)->toBeNull();
    Storage::disk('support_raw')->assertMissing('2026/12/x.eml');

    // Günlükte kişisel metin kalmaz.
    expect(json_encode(DB::table('activity_log')->where('subject_id', $ticket->getKey())->pluck('properties')))->not->toContain('Kişisel konu');
});

it('refuses to anonymize open tickets and is idempotent', function () {
    $service = app(TicketPrivacyService::class);
    $open = app(TicketService::class)->open(new OpenTicketData(subject: 'Açık', body: 'Hâlâ açık bir talep var.', requesterName: 'Ada', requesterEmail: 'ada@example.com', channel: TicketChannel::WebForm));

    expect($service->anonymize($open))->toBeFalse()->and($open->refresh()->requester_email)->toBe('ada@example.com');

    $closed = closedTicket('grace@example.com');
    expect($service->anonymize($closed))->toBeTrue()->and($service->anonymize($closed->refresh()))->toBeFalse();
});

it('anonymizes every closed ticket of a requester and reports skipped open ones', function () {
    $a = closedTicket('ada@example.com');
    $b = closedTicket('ada@example.com');
    $open = app(TicketService::class)->open(new OpenTicketData(subject: 'Açık', body: 'Hâlâ açık bir talep var.', requesterName: 'Ada', requesterEmail: 'ada@example.com', channel: TicketChannel::WebForm));
    $lookup = app(AccessTokenService::class)->issueLookup('ada@example.com');

    $result = app(TicketPrivacyService::class)->anonymizeRequester('ADA@example.com', test()->agent);

    expect($result)->toBe(['anonymized' => 2, 'skipped_open' => 1])
        ->and($a->refresh()->anonymized_at)->not->toBeNull()
        ->and($b->refresh()->anonymized_at)->not->toBeNull()
        ->and($open->refresh()->anonymized_at)->toBeNull()
        ->and(app(AccessTokenService::class)->verifyLookup($lookup))->toBeNull();
});

it('hides anonymized messages and attachments from the portal', function () {
    $ticket = closedTicket();
    $message = $ticket->messages()->where('direction', 'inbound')->first();
    $uuid = $message->getMedia('attachments')->first()->uuid;
    $raw = app(AccessTokenService::class)->issueForTicket($ticket);
    app(TicketPrivacyService::class)->anonymize($ticket);

    $this->get(route('support.portal.attachment', ['media' => $uuid]))->assertNotFound();
    expect($raw)->toBeString();
});

it('prunes tickets past the retention window and leaves recent and open ones alone', function () {
    config(['support.retention.days' => 365]);
    $old = closedTicket('old@example.com');
    Ticket::query()->whereKey($old->getKey())->update(['closed_at' => now()->subDays(400)]);
    $recent = closedTicket('recent@example.com');
    $open = app(TicketService::class)->open(new OpenTicketData(subject: 'Açık', body: 'Hâlâ açık bir talep var.', requesterName: 'Ada', requesterEmail: 'open@example.com', channel: TicketChannel::WebForm));
    Ticket::query()->whereKey($open->getKey())->update(['created_at' => now()->subDays(900)]);

    Artisan::call('support:prune');

    expect($old->refresh()->anonymized_at)->not->toBeNull()
        ->and($recent->refresh()->anonymized_at)->toBeNull()
        ->and($open->refresh()->anonymized_at)->toBeNull();
});

it('keeps tickets forever when no retention period is configured, but still drops old raw mail files', function () {
    config(['support.retention.days' => null, 'support.retention.raw_email_days' => 30]);
    $ticket = closedTicket();
    Ticket::query()->whereKey($ticket->getKey())->update(['closed_at' => now()->subYears(5)]);
    InboundEmail::query()->update(['received_at' => now()->subDays(60)]);

    Artisan::call('support:prune');

    expect($ticket->refresh()->anonymized_at)->toBeNull()
        ->and(InboundEmail::query()->sole()->raw_path)->toBeNull();
    Storage::disk('support_raw')->assertMissing('2026/12/x.eml');
    expect(SupportMessage::query()->where('ticket_id', $ticket->getKey())->count())->toBeGreaterThan(0);
});

it('is scheduled daily', function () {
    $events = collect(app(Schedule::class)->events())->filter(fn ($event) => str_ends_with((string) $event->command, ' support:prune'));

    expect($events)->toHaveCount(1)->and($events->first()->expression)->toBe('30 3 * * *');
});
