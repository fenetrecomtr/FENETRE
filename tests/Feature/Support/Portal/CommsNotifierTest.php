<?php

use App\Enums\Comms\NotificationEvent;
use App\Enums\Support\AssignmentStrategy;
use App\Enums\Support\SupportNotificationEvent;
use App\Models\Comms\OutboundMessage;
use App\Models\Support\AccessToken;
use App\Models\Support\CsatResponse;
use App\Services\Comms\DispatchResult;
use App\Services\Comms\NotificationDispatcher;
use App\Services\Comms\Recipient;
use App\Services\Support\Data\MessageData;
use App\Services\Support\Notifications\CommsSupportNotifier;
use App\Services\Support\Notifications\SupportNotifier;
use App\Services\Support\Portal\AccessTokenService;
use App\Services\Support\Portal\TicketLookupService;
use App\Services\Support\TicketService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Feature\Support\Portal\PortalTestHelpers;
use Tests\Feature\Support\SupportTestHelpers;

/** Dağıtıcı çağrılarını kaydeden sahte; gerçek gönderim yapmaz. */
function recordingDispatcher(): object
{
    $fake = new class extends NotificationDispatcher
    {
        /** @var list<array{0: NotificationEvent, 1: array<string, mixed>}> */
        public array $calls = [];

        public function __construct() {}

        public function dispatch(NotificationEvent|string $event, array $context = []): DispatchResult
        {
            $this->calls[] = [is_string($event) ? NotificationEvent::from($event) : $event, $context];

            return DispatchResult::failure();
        }

        /** @return list<array<string, mixed>> */
        public function for(NotificationEvent $event): array
        {
            return array_values(array_map(fn (array $call): array => $call[1], array_filter($this->calls, fn (array $call): bool => $call[0] === $event)));
        }
    };

    app()->instance(NotificationDispatcher::class, $fake);

    return $fake;
}

beforeEach(function () {
    $this->queue = SupportTestHelpers::defaultQueue(strategy: AssignmentStrategy::RoundRobin);
    $this->agent = SupportTestHelpers::agentIn($this->queue);
    app()->bind(SupportNotifier::class, CommsSupportNotifier::class);
    $this->dispatcher = recordingDispatcher();
});

it('sends the acknowledgement to the requester with a working magic link', function () {
    [$ticket] = PortalTestHelpers::ticketWithToken();

    $calls = $this->dispatcher->for(NotificationEvent::SupportTicketReceived);

    expect($calls)->toHaveCount(1);
    $recipient = $calls[0]['recipients'][0];
    $url = $calls[0]['data']['action_url'];
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    expect($recipient)->toBeInstanceOf(Recipient::class)
        ->and($recipient->email)->toBe('ada@example.com')
        ->and($url)->toContain('/support/tickets/'.$ticket->public_id)
        ->and($calls[0]['data']['ticket.number'])->toBe($ticket->ticket_no)
        ->and(app(AccessTokenService::class)->verifyForTicket($query['token'], $ticket))->not->toBeNull();

    PortalTestHelpers::follow($this, $url)->assertOk();
});

it('notifies the assignee of a new ticket and skips the queue broadcast', function () {
    PortalTestHelpers::ticketWithToken();

    $assigned = $this->dispatcher->for(NotificationEvent::SupportTicketAssigned);

    expect($assigned)->toHaveCount(1)
        ->and($assigned[0]['recipients'][0]->getKey())->toBe($this->agent->getKey())
        ->and($this->dispatcher->for(NotificationEvent::SupportTicketCreated))->toBe([]);
});

it('notifies the queue when nobody is assigned', function () {
    $this->queue->forceFill(['assignment_strategy' => AssignmentStrategy::Manual])->save();

    PortalTestHelpers::ticketWithToken();

    $created = $this->dispatcher->for(NotificationEvent::SupportTicketCreated);
    expect($created)->toHaveCount(1)
        ->and(array_map(fn ($user) => $user->getKey(), $created[0]['recipients']))->toBe([$this->agent->getKey()])
        ->and($created[0]['data']['customer.name'])->toBe('Ada Lovelace');
});

it('sends agent replies to the requester with excerpt and author but without internal notes', function () {
    [$ticket] = PortalTestHelpers::ticketWithToken();
    $tickets = app(TicketService::class);

    $tickets->addNote($ticket, 'Dahili: müşteri zor biri', $this->agent);
    $tickets->reply($ticket->refresh(), new MessageData('Merhaba, sürümünüzü paylaşır mısınız?'), $this->agent);

    $replies = $this->dispatcher->for(NotificationEvent::SupportTicketRepliedStaff);

    expect($replies)->toHaveCount(1)
        ->and($replies[0]['data']['reply.excerpt'])->toBe('Merhaba, sürümünüzü paylaşır mısınız?')
        ->and($replies[0]['data']['agent.name'])->toBe(Str::before($this->agent->name, ' '))
        ->and(json_encode($replies))->not->toContain('Dahili');
});

it('alerts the assignee when the customer replies', function () {
    [$ticket] = PortalTestHelpers::ticketWithToken();

    app(TicketService::class)->receiveCustomerMessage($ticket->refresh(), new MessageData('Yeni bilgi ekliyorum'));

    $replied = $this->dispatcher->for(NotificationEvent::SupportTicketRepliedCustomer);
    expect($replied)->toHaveCount(1)->and($replied[0]['recipients'][0]->getKey())->toBe($this->agent->getKey());
});

it('sends resolution and survey mails once per resolution cycle', function () {
    [$ticket] = PortalTestHelpers::ticketWithToken();
    $tickets = app(TicketService::class);

    $tickets->resolve($ticket->refresh());

    $resolved = $this->dispatcher->for(NotificationEvent::SupportTicketResolved);
    $survey = $this->dispatcher->for(NotificationEvent::SupportCsatRequest);

    expect($resolved)->toHaveCount(1)->and($survey)->toHaveCount(1)
        ->and($survey[0]['data']['action_url'])->toContain('/support/csat/')
        ->and(CsatResponse::query()->count())->toBe(1);

    // Yeniden açılıp tekrar çözülünce yeni döngü, yeni anket.
    $tickets->reopen($ticket->refresh());
    $tickets->resolve($ticket->refresh());

    expect($this->dispatcher->for(NotificationEvent::SupportCsatRequest))->toHaveCount(2)
        ->and(CsatResponse::query()->count())->toBe(2);
});

it('gives every dispatch a stable dedupe key so retries cannot send twice', function () {
    [$ticket] = PortalTestHelpers::ticketWithToken();
    app(TicketService::class)->resolve($ticket->refresh());

    $dedupes = array_map(fn (array $call): mixed => $call[1]['dedupe'] ?? null, $this->dispatcher->calls);
    $keys = array_map(fn (array $call): string => $call[0]->value.'|'.$call[1]['dedupe'], $this->dispatcher->calls);

    expect($dedupes)->not->toBeEmpty();

    foreach ($dedupes as $dedupe) {
        expect($dedupe)->toBeString()->not->toBe('');
    }

    expect(array_unique($keys))->toHaveCount(count($keys));
});

it('stays silent for events without a catalog counterpart', function () {
    [$ticket] = PortalTestHelpers::ticketWithToken();
    $before = count($this->dispatcher->calls);

    app(SupportNotifier::class)->notify(SupportNotificationEvent::TicketEscalated, $ticket);
    app(SupportNotifier::class)->notify(SupportNotificationEvent::PendingReminder, $ticket);

    expect($this->dispatcher->calls)->toHaveCount($before);
});

it('sends SLA alerts to the assignee and queue manager', function () {
    [$ticket] = PortalTestHelpers::ticketWithToken();
    $manager = SupportTestHelpers::agentIn($this->queue);
    $this->queue->forceFill(['manager_id' => $manager->getKey()])->save();

    app(SupportNotifier::class)->notify(SupportNotificationEvent::SlaBreached, $ticket->refresh(), ['clock' => 'first_response']);

    $alerts = $this->dispatcher->for(NotificationEvent::SupportTicketSlaBreached);
    $ids = array_map(fn ($user) => $user->getKey(), $alerts[0]['recipients']);

    expect($alerts)->toHaveCount(1)
        ->and($ids)->toEqualCanonicalizing([$this->agent->getKey(), $manager->getKey()])
        ->and($alerts[0]['data']['sla.due_at'])->toEqual($ticket->first_response_due_at);
});

it('mails the lookup link only when matching tickets exist', function () {
    PortalTestHelpers::ticketWithToken('ada@example.com');
    $this->dispatcher->calls = [];
    $lookup = app(TicketLookupService::class);

    $lookup->request('nobody@example.com', 'tr');
    expect($this->dispatcher->calls)->toBe([]);

    $lookup->request('ADA@example.com', 'tr');
    $calls = $this->dispatcher->for(NotificationEvent::SupportTicketLookup);

    expect($calls)->toHaveCount(1)
        ->and($this->dispatcher->for(NotificationEvent::SupportTicketReceived))->toBe([])
        ->and($calls[0]['data']['action_url'])->toContain('/support/tickets?token=');

    parse_str((string) parse_url($calls[0]['data']['action_url'], PHP_URL_QUERY), $query);
    expect(app(AccessTokenService::class)->verifyLookup($query['token']))->not->toBeNull();
});

it('delivers the acknowledgement through the real comms pipeline with the magic link in the message', function () {
    app()->forgetInstance(NotificationDispatcher::class);
    Queue::fake();
    $this->queue->forceFill(['assignment_strategy' => AssignmentStrategy::Manual])->save();

    [$ticket] = PortalTestHelpers::ticketWithToken();

    $message = OutboundMessage::query()->where('event', NotificationEvent::SupportTicketReceived->value)->where('channel', 'mail')->first();

    expect($message)->not->toBeNull()
        ->and($message->body_text)->toContain($ticket->ticket_no)
        ->and($message->body_text.$message->body_html)->toContain('/support/tickets/'.$ticket->public_id);
});

it('issues one access token per delivered notification, not per attempt', function () {
    [$ticket] = PortalTestHelpers::ticketWithToken();
    $notifier = app(SupportNotifier::class);
    $tokensBefore = $ticket->accessTokens()->count();

    // Aynı olay (aynı tekilleştirme anahtarı) tekrar tekrar bildirilse de jeton tablosu şişmez.
    foreach (range(1, 5) as $ignored) {
        $notifier->notify(SupportNotificationEvent::TicketOpenedAcknowledgement, $ticket->refresh());
    }

    expect($ticket->accessTokens()->count())->toBe($tokensBefore);

    $lookup = app(TicketLookupService::class);
    $lookup->request('ada@example.com', 'tr');
    $lookup->request('ada@example.com', 'tr');
    $lookup->request('ada@example.com', 'tr');

    expect(AccessToken::query()->where('scope', 'lookup')->count())->toBe(1);
});

it('copies the agent reply to e-mail followers with the same link', function () {
    [$ticket] = PortalTestHelpers::ticketWithToken();
    app(TicketService::class)->addFollowerEmail($ticket->refresh(), 'colleague@example.com', 'Colleague');
    app(TicketService::class)->reply($ticket->refresh(), new MessageData('Çözüm adımları aşağıdadır.'), $this->agent);

    $replies = $this->dispatcher->for(NotificationEvent::SupportTicketRepliedStaff);
    $emails = array_map(fn (array $call): string => $call['recipients'][0]->email, $replies);

    expect($emails)->toEqualCanonicalizing(['ada@example.com', 'colleague@example.com'])
        ->and($replies[0]['data']['action_url'])->toBe($replies[1]['data']['action_url']);
});

it('shows the agent name according to the configured display mode', function (string $mode, ?string $expected) {
    config(['support.agent_name_display' => $mode]);
    [$ticket] = PortalTestHelpers::ticketWithToken();
    $this->agent->forceFill(['name' => 'Kamille Mills'])->save();

    app(TicketService::class)->reply($ticket->refresh(), new MessageData('Merhaba'), $this->agent->refresh());

    $name = $this->dispatcher->for(NotificationEvent::SupportTicketRepliedStaff)[0]['data']['agent.name'];

    expect($name)->toBe($expected ?? __('support_portal.ticket.team_name'));
})->with([
    'first name' => ['first_name', 'Kamille'],
    'full name' => ['full', 'Kamille Mills'],
    'team' => ['team', null],
]);
