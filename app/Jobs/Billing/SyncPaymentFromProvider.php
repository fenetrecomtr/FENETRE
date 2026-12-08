<?php

namespace App\Jobs\Billing;

use App\Models\Billing\Payment;
use App\Services\Billing\Gateways\Processing\PaymentSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Ödemenin durumunu sağlayıcıdan okuyup uygular (dönüş sayfası ve kayıp webhook kurtarma). */
class SyncPaymentFromProvider implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $paymentId)
    {
        $this->onQueue((string) config('comms.queues.critical'));
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [15, 120];
    }

    public function handle(PaymentSyncService $sync): void
    {
        $sync->sync(Payment::query()->findOrFail($this->paymentId));
    }
}
