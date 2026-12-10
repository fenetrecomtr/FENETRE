<?php

namespace App\Services\Monitoring\Status\Subscriptions;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Halka açık durum bildirimini onaylı abonelere dağıtır. Dağıtım model olayının içinde değil kuyrukta yapılır: kaydı
 * kaydeden istek abone sayısıyla yavaşlamaz ve bir aboneye ait hata olayın kaydını bozmaz. Abone başına tekilleştirme
 * `SubscriptionService::notify()` içindedir; iş yeniden denendiğinde yalnız eksik kalan abonelere gönderilir.
 */
final class DispatchStatusNotice implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var list<int> Yeniden deneme bekleme süreleri (saniye) */
    public array $backoff = [60, 300];

    /**
     * @param  string  $kind  `StatusMail::INCIDENT_*` ya da `StatusMail::MAINTENANCE`
     * @param  string  $dedupeKey  Aynı bildirimin abone başına yinelenmesini önleyen anahtar (tür + konu + güncelleme)
     */
    public function __construct(
        public readonly string $kind,
        public readonly string $subjectId,
        public readonly string $dedupeKey,
    ) {
        $this->onQueue((string) config('monitoring.queues.notify'));
        $this->afterCommit();
    }

    public function handle(SubscriptionService $subscriptions): void
    {
        $subscriptions->notify($this->kind, $this->subjectId, $this->dedupeKey);
    }
}
