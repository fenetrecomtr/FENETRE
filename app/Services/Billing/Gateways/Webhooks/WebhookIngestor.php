<?php

namespace App\Services\Billing\Gateways\Webhooks;

use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\PaymentEventStatus;
use App\Jobs\Billing\ProcessPaymentEvent;
use App\Models\Billing\PaymentEvent;
use App\Services\Billing\Fulfillment\BillingNotifier;
use App\Services\Billing\Gateways\Data\VerifiedWebhook;
use App\Services\Billing\Gateways\Exceptions\InvalidWebhookSignature;
use App\Services\Billing\Gateways\GatewayRouter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Webhook girişi: imzayı doğrular, olayı `payment_events`'e TEK KEZ yazar (sağlayıcı olay kimliği benzersizdir) ve
 * işlemeyi kuyruğa bırakır. Aynı olay ikinci kez gelirse yeni kayıt/iş oluşmaz (idempotent). Geçersiz imzalı istekler
 * veritabanına yazılmaz; yalnız günlüğe ve (kısıtlı) yönetici uyarısına gider.
 */
final class WebhookIngestor
{
    public function __construct(private readonly GatewayRouter $gateways, private readonly BillingNotifier $notifier) {}

    /**
     * @param  Request  $request
     *
     * @throws InvalidWebhookSignature
     */
    public function ingest(GatewayKey $key, object $request, ?string $ip): IngestResult
    {
        try {
            $verified = $this->gateways->forKey($key)->verifyWebhook($request);
        } catch (InvalidWebhookSignature $exception) {
            Log::channel('stack')->warning('billing.webhook_rejected', ['gateway' => $key->value, 'reason' => $exception->getMessage()]);
            $this->notifier->webhookInvalid($key->value);

            throw $exception;
        }

        return $this->store($verified, $ip);
    }

    private function store(VerifiedWebhook $verified, ?string $ip): IngestResult
    {
        $payload = $verified->payload + ['refs' => array_filter([
            'payment' => $verified->providerPaymentReference,
            'session' => $verified->providerSessionReference,
            'payment_public_id' => $verified->paymentPublicId,
        ])];
        $now = now();
        $ignored = $verified->eventType === null;

        $inserted = DB::table('payment_events')->insertOrIgnore([
            'public_id' => (string) Str::ulid(),
            'gateway' => $verified->gateway->value,
            'provider_event_id' => $verified->providerEventId,
            'event_type' => $verified->eventType === null ? Str::limit($verified->providerEventType, 80, '') : $verified->eventType->value,
            'status' => ($ignored ? PaymentEventStatus::Ignored : PaymentEventStatus::Received)->value,
            'attempts' => 0,
            'payload_hash' => hash('sha256', (string) json_encode($payload)),
            'payload' => json_encode($payload),
            'provider_created_at' => $verified->createdAt?->toDateTimeString(),
            'received_at' => $now,
            'processed_at' => $ignored ? $now : null,
            'ip' => $ip,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $event = PaymentEvent::query()->where('gateway', $verified->gateway->value)->where('provider_event_id', $verified->providerEventId)->firstOrFail();

        if ($inserted === 1 && ! $ignored) {
            DB::afterCommit(fn () => ProcessPaymentEvent::dispatch($event->id));
        }

        return new IngestResult($event, $inserted === 0);
    }
}
