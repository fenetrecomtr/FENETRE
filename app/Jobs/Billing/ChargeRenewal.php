<?php

namespace App\Jobs\Billing;

use App\Models\Billing\Payment;
use App\Services\Billing\Subscriptions\RenewalCharger;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Yenileme ödemesini kayıtlı yöntemle çeker. Yeniden denemede aynı ödeme satırı ve aynı idempotency anahtarı kullanılır
 * (çift çekim olmaz); denemeler tükenince ödeme başarısız yapılır ve dunning zinciri başlar.
 */
class ChargeRenewal implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public function __construct(public readonly int $paymentId)
    {
        $this->onQueue((string) config('comms.queues.critical'));
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 300, 1800];
    }

    public function handle(RenewalCharger $charger): void
    {
        $charger->charge(Payment::query()->findOrFail($this->paymentId));
    }

    public function failed(Throwable $exception): void
    {
        $payment = Payment::query()->find($this->paymentId);

        if ($payment !== null) {
            app(RenewalCharger::class)->abandon($payment);
        }
    }
}
