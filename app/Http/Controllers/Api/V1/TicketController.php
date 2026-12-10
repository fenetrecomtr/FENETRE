<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Support\TicketChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListTicketMessagesRequest;
use App\Http\Requests\Api\ListTicketsRequest;
use App\Http\Requests\Api\ReplyToTicketRequest;
use App\Http\Resources\Api\TicketMessageResource;
use App\Http\Resources\Api\TicketResource;
use App\Models\Customer;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Api\ApiOperation;
use App\Services\Api\ApiScope;
use App\Services\Api\Problem;
use App\Services\Support\Data\MessageData;
use App\Services\Support\Exceptions\InvalidTicketTransition;
use App\Services\Support\Exceptions\TicketOperationRejected;
use App\Services\Support\TicketService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Destek talepleri: okuma ve yanıt yazma. Yanıt, panelle aynı `TicketService` üzerinden gider (SLA, durum geçişi,
 * bildirim ve etkinlik günlüğü kuralları tek yerde); iç notlar API'ye hiçbir koşulda açılmaz.
 */
class TicketController extends Controller
{
    #[ApiOperation(summary: 'List support tickets.', tag: 'tickets', scope: ApiScope::TicketsRead, response: TicketResource::class, list: true, request: ListTicketsRequest::class)]
    public function index(ListTicketsRequest $request): AnonymousResourceCollection
    {
        $query = Ticket::query()
            ->with('customer:id,public_id')
            ->notSpam()
            ->when($request->validated('status'), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->validated('priority'), fn ($query, string $priority) => $query->where('priority', $priority))
            ->when($request->validated('customer'), fn ($query, string $customer) => $query->whereIn('customer_id', Customer::query()->where('public_id', $customer)->select('id')))
            ->when($request->updatedSince(), fn ($query, CarbonImmutable $since) => $query->where('updated_at', '>=', $since))
            ->orderBy('id');

        return TicketResource::collection($query->cursorPaginate($request->perPage())->withQueryString());
    }

    #[ApiOperation(summary: 'Show a support ticket.', tag: 'tickets', scope: ApiScope::TicketsRead, response: TicketResource::class)]
    public function show(string $publicId): TicketResource
    {
        return new TicketResource($this->findTicket($publicId));
    }

    #[ApiOperation(summary: 'List the customer-visible messages of a ticket (internal notes are never returned).', tag: 'tickets', scope: ApiScope::TicketsRead, response: TicketMessageResource::class, list: true, request: ListTicketMessagesRequest::class)]
    public function messages(ListTicketMessagesRequest $request, string $publicId): AnonymousResourceCollection
    {
        $ticket = $this->findTicket($publicId);

        $query = $ticket->publicMessages()->reorder('id');

        return TicketMessageResource::collection($query->cursorPaginate($request->perPage())->withQueryString());
    }

    #[ApiOperation(summary: 'Reply to a ticket as the token owner.', tag: 'tickets', scope: ApiScope::TicketsReply, response: TicketMessageResource::class, request: ReplyToTicketRequest::class, errors: ['ticket_not_writable' => 409])]
    public function reply(ReplyToTicketRequest $request, string $publicId, TicketService $tickets): JsonResponse
    {
        $ticket = $this->findTicket($publicId);
        $agent = $request->user();
        abort_unless($agent instanceof User, 401);

        try {
            $message = $tickets->reply(
                $ticket,
                new MessageData(body: (string) $request->validated('body'), channel: TicketChannel::Panel),
                $agent,
                awaitCustomer: $request->boolean('await_customer'),
            );
        } catch (TicketOperationRejected|InvalidTicketTransition $exception) {
            return Problem::response(409, 'ticket_not_writable', $exception->getMessage());
        }

        return (new TicketMessageResource($message))->response()->setStatusCode(201);
    }

    private function findTicket(string $publicId): Ticket
    {
        return Ticket::query()->with('customer:id,public_id')->where('public_id', $publicId)->firstOrFail();
    }
}
