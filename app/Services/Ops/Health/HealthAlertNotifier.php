<?php

namespace App\Services\Ops\Health;

use App\Enums\Comms\NotificationEvent;
use App\Models\Ops\HealthCheckResult;
use App\Services\Comms\NotificationDispatcher;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sağlık denetimi kötüleştiğinde yöneticilere bildirim verir. Kanal, tercih ve bastırma mantığı
 * `NotificationDispatcher`'dadır; burada yalnız aynı denetim + durum için 30 dakikalık tekrar bekleme süresi uygulanır.
 * Bildirim hattındaki bir sorun sağlık denetimini bozmaz. Gönderilemeyen kötüleşme "bildirilmemiş" diye işaretlenir ve
 * durum değişmese bile sonraki çalıştırmada `retryUndelivered()` ile yeniden denenir (uyarı sessizce kaybolmaz).
 */
final class HealthAlertNotifier
{
    /** Aynı denetim ve durum için iki bildirim arasındaki en kısa süre (dakika). */
    private const COOLDOWN_MINUTES = 30;

    /** Bildirilemeyen kötüleşmenin işaretinin ömrü (saat): sorun bu sürede çözülmezse yeniden deneme bırakılır. */
    private const PENDING_HOURS = 24;

    public function __construct(private readonly NotificationDispatcher $dispatcher) {}

    /** Kötüleşmeyi bildirir; gönderilemezse yeniden deneme için işaretler. */
    public function notify(HealthCheckResult $result): void
    {
        $pendingKey = $this->pendingKey($result);
        $cooldownKey = sprintf('ops:health:alert:%s:%s', $result->check_key->value, $result->status->value);

        if (! Cache::add($cooldownKey, true, now()->addMinutes(self::COOLDOWN_MINUTES))) {
            return;
        }

        Cache::put($pendingKey, $result->status->value, now()->addHours(self::PENDING_HOURS));

        try {
            $this->dispatcher->dispatch(NotificationEvent::SystemHealthCheckFailed, [
                'subject' => $result,
                'dedupe' => 'health:'.$result->check_key->value.':'.$result->status->value.':'.$result->checked_at->getTimestamp(),
                'data' => [
                    'check.name' => $result->check_key->label(),
                    'reason' => $result->message(),
                ],
            ]);
            Cache::forget($pendingKey);
        } catch (Throwable $exception) {
            // Gönderilemeyen uyarı bekleme süresini tüketmesin: sonraki bildirim girişimi engellenmez.
            Cache::forget($cooldownKey);
            Log::warning('ops.health_alert_failed', ['check' => $result->check_key->value, 'exception' => $exception::class]);
        }
    }

    /** Durum değişmediği hâlde daha önce bildirilemeyen aynı kötüleşmeyi yeniden dener. */
    public function retryUndelivered(HealthCheckResult $current): void
    {
        if ($current->status->isDegraded() && Cache::get($this->pendingKey($current)) === $current->status->value) {
            $this->notify($current);
        }
    }

    /** Denetim düzeldiyse ya da durumu değiştiyse bekleyen yeniden deneme işaretini siler. */
    public function forgetUndelivered(HealthCheckResult $current): void
    {
        Cache::forget($this->pendingKey($current));
    }

    private function pendingKey(HealthCheckResult $result): string
    {
        return 'ops:health:alert:pending:'.$result->check_key->value;
    }
}
