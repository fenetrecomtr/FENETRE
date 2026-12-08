<?php

namespace App\Http\Controllers\Hooks\Billing;

use App\Enums\Billing\GatewayKey;
use App\Http\Controllers\Controller;
use App\Services\Billing\Gateways\Exceptions\InvalidWebhookSignature;
use App\Services\Billing\Gateways\GatewayRouter;
use App\Services\Billing\Gateways\Webhooks\WebhookIngestor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ödeme sağlayıcısı webhook ucu (`POST /hooks/payments/{driver}`). İnce denetleyici: yalnız sürücüyü, kaynak IP'yi ve
 * gövde boyutunu denetler; imza doğrulama ve olay kaydı `WebhookIngestor`'dadır. Yinelenen olay da 200 döner
 * (sağlayıcı yeniden göndermeyi bırakır) ama ikinci kez işlenmez.
 */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $driver, WebhookIngestor $ingestor, GatewayRouter $gateways): JsonResponse
    {
        $key = GatewayKey::tryFrom($driver);

        if ($key === null || ! $gateways->available($key->value)) {
            abort(404);
        }

        $allowed = (array) config('billing.webhook.allowed_ips');

        if ($allowed !== [] && ! in_array($request->ip(), $allowed, true)) {
            abort(403);
        }

        if (strlen($request->getContent()) > (int) config('billing.webhook.max_body_bytes')) {
            abort(413);
        }

        try {
            $result = $ingestor->ingest($key, $request, $request->ip());
        } catch (InvalidWebhookSignature) {
            return response()->json(['status' => 'invalid_signature'], 400);
        }

        return response()->json(['status' => $result->duplicate ? 'duplicate' : 'accepted']);
    }
}
