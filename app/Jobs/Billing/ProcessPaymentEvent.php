<?php

namespace App\Jobs\Billing;

use App\Models\Billing\PaymentEvent;
use App\Services\Billing\Gateways\Processing\PaymentEventProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Kaydedilmiş sağlayıcı olayını işler; geçici hatalarda artan beklemeyle yeniden dener, tükenince olayı `failed` yapar. */
class ProcessPaymentEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public readonly int $eventId)
    {
        $this->onQueue((string) config('comms.queues.webhooks'));
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 60, 300, 1800];
    }

    public function handle(PaymentEventProcessor $processor): void
    {
        $processor->process(PaymentEvent::query()->findOrFail($this->eventId));
    }

    public function failed(Throwable $exception): void
    {
        PaymentEvent::query()->whereKey($this->eventId)->update(['status' => 'failed', 'processed_at' => now()]);
        Log::error('billing.payment_event_failed', ['event_id' => $this->eventId, 'error' => $exception->getMessage()]);
    }
}
