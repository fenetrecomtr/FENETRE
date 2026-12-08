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
 * Bildirim hattındaki bir sorun sağlık denetimini bozmaz.
 */
final class HealthAlertNotifier
{
    /** Aynı denetim ve durum için iki bildirim arasındaki en kısa süre (dakika). */
    private const COOLDOWN_MINUTES = 30;

    public function __construct(private readonly NotificationDispatcher $dispatcher) {}

    public function notify(HealthCheckResult $result): void
    {
        $cooldownKey = sprintf('ops:health:alert:%s:%s', $result->check_key->value, $result->status->value);

        if (! Cache::add($cooldownKey, true, now()->addMinutes(self::COOLDOWN_MINUTES))) {
            return;
        }

        try {
            $this->dispatcher->dispatch(NotificationEvent::SystemHealthCheckFailed, [
                'subject' => $result,
                'dedupe' => 'health:'.$result->check_key->value.':'.$result->status->value.':'.$result->checked_at->getTimestamp(),
                'data' => [
                    'check.name' => $result->check_key->label(),
                    'reason' => $result->message(),
                ],
            ]);
        } catch (Throwable $exception) {
            Log::warning('ops.health_alert_failed', ['check' => $result->check_key->value, 'exception' => $exception::class]);
        }
    }
}
