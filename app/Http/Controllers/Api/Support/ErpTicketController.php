<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\Erp\ErpRequest;
use App\Http\Requests\Support\Erp\MessagesRequest;
use App\Http\Requests\Support\Erp\OpenTicketRequest;
use App\Http\Requests\Support\Erp\ReplyRequest;
use App\Http\Requests\Support\Erp\TicketStatusRequest;
use App\Http\Resources\Support\ErpMessageResource;
use App\Http\Resources\Support\ErpTicketResource;
use App\Services\Support\Erp\ErpLicenseContext;
use App\Services\Support\Erp\ErpTicketService;
use App\Services\Support\Erp\LicenseContextGateway;
use App\Services\Support\Portal\AccessTokenService;
use App\Services\Support\Portal\PortalLinks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * ERP kurulumlarının destek ucu. Denetleyici ince: kimliği lisans bağlamına çevirir, işi `ErpTicketService`'e verir,
 * cevabı Resource sınıflarıyla biçimler.
 */
class ErpTicketController extends Controller
{
    public function __construct(
        private readonly LicenseContextGateway $gateway,
        private readonly ErpTicketService $service,
        private readonly AccessTokenService $tokens,
        private readonly PortalLinks $links,
    ) {}

    /** `POST tickets`: talep açar (`201`); aynı `idempotency_key` tekrarında mevcut talep `200` ile döner. */
    public function store(OpenTicketRequest $request): JsonResponse
    {
        $result = $this->service->open($this->context($request), $request->toInput());

        // Takip bağlantısı yalnız yeni talepte üretilir: tekrarlanan (idempotent) çağrılar jeton biriktirmez.
        $resource = new ErpTicketResource($result['ticket']);

        if ($result['created']) {
            $resource->statusUrl($this->links->ticket($result['ticket'], $this->tokens->issueForTicket($result['ticket'])));
        }

        return $resource->response()->setStatusCode($result['created'] ? 201 : 200);
    }

    /** `POST tickets/status`: lisansın son talepleri. */
    public function status(TicketStatusRequest $request): AnonymousResourceCollection
    {
        return ErpTicketResource::collection($this->service->recent($this->context($request)));
    }

    /** `POST tickets/{public_id}/replies`: müşteri yanıtı (`201`); kapalı talepte takip talebi açılır. */
    public function reply(ReplyRequest $request, string $publicId): JsonResponse
    {
        $result = $this->service->reply($this->context($request), $publicId, $request->validated('message'));

        return response()->json([
            'ticket' => (new ErpTicketResource($result['ticket']))->resolve($request),
            'message' => (new ErpMessageResource($result['message']))->resolve($request),
            'follow_up' => $result['follow_up'],
        ], 201);
    }

    /** `POST tickets/{public_id}/messages`: müşteriye görünen iletiler (sayfalı). */
    public function messages(MessagesRequest $request, string $publicId): JsonResponse
    {
        $result = $this->service->conversation($this->context($request), $publicId, $request->validated('after'));

        return response()->json([
            'ticket' => (new ErpTicketResource($result['ticket']))->resolve($request),
            'data' => ErpMessageResource::collection($result['messages'])->resolve($request),
            'next_after' => $result['next_after'],
        ]);
    }

    private function context(ErpRequest $request): ErpLicenseContext
    {
        return $this->gateway->authenticate($request->validated('key'), $request->validated('domain'), $request);
    }
}
