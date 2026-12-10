<?php

namespace App\Services\Billing\Gateways\Processing;

use App\Enums\Billing\GatewayEventType;
use App\Enums\Billing\PaymentEventStatus;
use App\Enums\Billing\RefundStatus;
use App\Models\Billing\Payment;
use App\Models\Billing\PaymentEvent;
use App\Services\Billing\Gateways\Data\MethodSnapshot;
use App\Services\Billing\Gateways\GatewayRouter;
use App\Services\Billing\Gateways\SafeText;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Kaydedilmiş sağlayıcı olayını işler (idempotent: işlenmiş/yok sayılmış olay yeniden işlenmez; geçici sağlayıcı hatası
 * olayı yeniden denenebilir bırakır). Ödeme olaylarında karar webhook gövdesine değil sağlayıcıdan yeniden okunan
 * güncel ödeme nesnesine göre verilir; böylece sıra bozukluğu ve sahte/eski içerik etkisizdir.
 */
final class PaymentEventProcessor
{
    public function __construct(
        private readonly GatewayRouter $gateways,
        private readonly PaymentProcessor $processor,
        private readonly RefundSettler $refunds,
        private readonly DisputeSettler $disputes,
        private readonly PaymentMethodUpdater $methods,
    ) {}

    /** @throws Throwable Yeniden denenebilir hata (olay `received` kalır, iş kuyruğu yeniden dener) */
    public function process(PaymentEvent $event): PaymentEventStatus
    {
        return $this->run($event, [PaymentEventStatus::Received, PaymentEventStatus::Failed, PaymentEventStatus::Processing]);
    }

    /**
     * Yönetici müdahalesiyle yeniden işleme: `process` gibidir, ek olarak inceleme bekleyen (`needs_review`) olayı da
     * satır kilidi altında alır. İşleme hata verirse inceleme bekleyen olay bu durumunda kalır.
     *
     * @throws Throwable
     */
    public function reprocess(PaymentEvent $event): PaymentEventStatus
    {
        return $this->run($event, [PaymentEventStatus::Received, PaymentEventStatus::Failed, PaymentEventStatus::Processing, PaymentEventStatus::NeedsReview]);
    }

    /**
     * @param  list<PaymentEventStatus>  $processable  İşlenmeye uygun durumlar
     *
     * @throws Throwable
     */
    private function run(PaymentEvent $event, array $processable): PaymentEventStatus
    {
        $previous = $event->status;

        $locked = DB::transaction(function () use ($event, $processable, &$previous): ?PaymentEvent {
            $row = PaymentEvent::query()->lockForUpdate()->findOrFail($event->id);

            if (! in_array($row->status, $processable, true)) {
                return null;
            }

            $previous = $row->status;
            $row->forceFill(['status' => PaymentEventStatus::Processing, 'attempts' => $row->attempts + 1])->save();

            return $row;
        });

        if ($locked === null) {
            return $event->status;
        }

        try {
            [$status, $note, $payment] = $this->handle($locked);
        } catch (Throwable $exception) {
            $locked->forceFill(['status' => $previous === PaymentEventStatus::NeedsReview ? PaymentEventStatus::NeedsReview : PaymentEventStatus::Received, 'error' => SafeText::clean($exception->getMessage(), 500)])->save();

            throw $exception;
        }

        $locked->forceFill([
            'status' => $status,
            'payment_id' => $payment?->id,
            'order_id' => $payment?->order_id,
            'processed_at' => now(),
            'error' => $note,
        ])->save();

        return $status;
    }

    /** @return array{0: PaymentEventStatus, 1: ?string, 2: ?Payment} */
    private function handle(PaymentEvent $event): array
    {
        $type = GatewayEventType::tryFrom($event->event_type);
        $payload = (array) $event->payload;
        $refs = (array) ($payload['refs'] ?? []);
        $payment = $this->match($event, $refs);

        if ($type === GatewayEventType::PaymentMethodUpdated) {
            $this->method($event, $payload);

            return [PaymentEventStatus::Processed, null, null];
        }

        if ($type === null) {
            return [PaymentEventStatus::Ignored, null, $payment];
        }

        if ($payment === null) {
            return [PaymentEventStatus::Ignored, 'payment_not_found', null];
        }

        $result = match (true) {
            in_array($type, [GatewayEventType::RefundSucceeded, GatewayEventType::RefundFailed], true) => $this->refund($payment, $type, (array) ($payload['refund'] ?? [])),
            in_array($type, [GatewayEventType::DisputeOpened, GatewayEventType::DisputeUpdated, GatewayEventType::DisputeClosed], true) => $this->disputes->settle($payment, (array) ($payload['dispute'] ?? [])),
            default => $this->payment($payment, $refs),
        };

        return $result->needsReview()
            ? [PaymentEventStatus::NeedsReview, $result->reason, $payment]
            : [PaymentEventStatus::Processed, null, $payment];
    }

    /**
     * Ödeme yöntemi olayı: kart ekleme oturumu tamamlandıysa yöntemi kaydeder; sağlayıcı kartı yenilediyse tazeler.
     * Ödemeyle birlikte saklanan yöntem ödeme başarısında zaten kaydedilir; yalnız `attached` olayı bu yüzden işlenmez.
     *
     * @param  array<string, mixed>  $payload
     */
    private function method(PaymentEvent $event, array $payload): void
    {
        $refs = (array) ($payload['refs'] ?? []);

        if (isset($payload['setup'], $refs['session'])) {
            $this->methods->completeSetup($event->gateway, (string) $refs['session'], (array) $payload['setup']);

            return;
        }

        $method = (array) ($payload['method'] ?? []);

        if (($payload['type'] ?? null) === 'payment_method.automatically_updated' && isset($method['ref'])) {
            $this->methods->refresh($event->gateway, new MethodSnapshot(
                (string) $method['ref'],
                isset($method['customer_ref']) ? (string) $method['customer_ref'] : null,
                $method['brand'] ?? null,
                $method['last4'] ?? null,
                isset($method['exp_month']) ? (int) $method['exp_month'] : null,
                isset($method['exp_year']) ? (int) $method['exp_year'] : null,
            ));
        }
    }

    /** @param  array<string, mixed>  $refs */
    private function payment(Payment $payment, array $refs): ApplyResult
    {
        $reference = $payment->provider_session_ref ?? ($refs['session'] ?? null) ?? $payment->provider_payment_ref ?? ($refs['payment'] ?? null);

        if ($reference === null) {
            return ApplyResult::unchanged();
        }

        $snapshot = $this->gateways->forKey($payment->gateway)->retrievePayment((string) $reference);

        return $this->processor->apply($payment, $snapshot);
    }

    /** @param  array<string, mixed>  $data */
    private function refund(Payment $payment, GatewayEventType $type, array $data): ApplyResult
    {
        if (! isset($data['ref'], $data['amount'])) {
            return ApplyResult::unchanged();
        }

        return $this->refunds->settle(
            $payment,
            (string) $data['ref'],
            (string) $data['amount'],
            $type === GatewayEventType::RefundSucceeded ? RefundStatus::Succeeded : RefundStatus::Failed,
            isset($data['public_id']) ? (string) $data['public_id'] : null,
        );
    }

    /**
     * Olayın ödemesini bulur: önce bizim kimliğimiz, sonra sağlayıcı ödeme/oturum referansı.
     *
     * @param  array<string, mixed>  $refs
     */
    private function match(PaymentEvent $event, array $refs): ?Payment
    {
        $query = Payment::query()->where('gateway', $event->gateway->value);

        return (isset($refs['payment_public_id']) ? (clone $query)->where('public_id', $refs['payment_public_id'])->first() : null)
            ?? (isset($refs['payment']) ? (clone $query)->where('provider_payment_ref', $refs['payment'])->first() : null)
            ?? (isset($refs['session']) ? (clone $query)->where('provider_session_ref', $refs['session'])->first() : null);
    }
}
