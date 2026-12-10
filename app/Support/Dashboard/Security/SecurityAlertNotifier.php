<?php

namespace App\Support\Dashboard\Security;

use App\Enums\Comms\NotificationEvent;
use App\Services\Comms\NotificationDispatcher;
use App\Support\Dashboard\Rows\SecurityAlert;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Kontrol paneli güvenlik uyarıları belirdiğinde yöneticilere bildirim (bildirim merkezi + tercihe göre e-posta) gönderir.
 * Kanal, tercih ve bastırma mantığı `NotificationDispatcher`'dadır; bu sınıf yalnız "ne zaman bildirilir" kararını verir:
 *
 *  - KRİTİK uyarı belirir belirmez (ilk değerlendirmede);
 *  - altyapı uyarıları (gerçek zamanlı akış, arama motoru) art arda `panel.realtime.notify_after_failures` kez
 *    görülürse (geçici kesinti bildirim yağdırmaz);
 *  - aynı kesinti süresince yalnız BİR kez (uyarı kalkıp yeniden belirirse yeni kesinti sayılır).
 *
 * Değerlendirme periyodik çalışır (`dashboard:warm`, 5 dakikada bir); sayfa görüntüleme bildirimi tetiklemez.
 * Bildirim hattındaki sorun paneli bozmaz.
 */
final class SecurityAlertNotifier
{
    /** Art arda ölçülmesi beklenen (geçici kesinti olabilen) altyapı uyarıları. */
    private const INFRASTRUCTURE = [SecurityAlertKey::Realtime, SecurityAlertKey::Search];

    /** Kesinti sayacının en uzun ömrü (saniye); değerlendirme durursa sayaç kendiliğinden düşer. */
    private const STREAK_TTL_SECONDS = 86400;

    /** Önceki değerlendirmedeki etkin uyarı kümesinin önbellek anahtarı. */
    private const ACTIVE_KEY = 'dashboard:alert:active';

    public function __construct(private readonly NotificationDispatcher $dispatcher) {}

    /**
     * @param  list<SecurityAlert>  $alerts  Şu an etkin uyarılar.
     * @return list<string> Bildirimi gönderilen uyarı anahtarları.
     */
    public function notify(array $alerts): array
    {
        $active = [];
        $sent = [];

        foreach ($alerts as $alert) {
            // Önem düzeyi yuvanın parçasıdır: uyarıdan kritiğe yükselen durum kendi eşiğiyle yeniden sayılır.
            $slot = $alert->key.':'.$alert->detail.':'.$alert->severityLevel()->value;
            $active[$slot] = true;
            $streak = $this->advance($slot);

            if ($streak < $this->threshold($alert)) {
                continue;
            }

            // Kesinti başına bir bildirim: gönderilmiş yuva işaretlenir (süresi her turda tazelenir); gönderim
            // başarısız olduysa işaret konmaz ve sonraki turda yeniden denenir.
            if (Cache::has($this->sentKey($slot))) {
                Cache::put($this->sentKey($slot), true, self::STREAK_TTL_SECONDS);
            } elseif ($this->send($alert, $slot)) {
                Cache::put($this->sentKey($slot), true, self::STREAK_TTL_SECONDS);
                $sent[] = $alert->key;
            }
        }

        $this->forgetResolved($active);

        return $sent;
    }

    /** Uyarının bildirim eşiği: kritik 1, altyapı yapılandırılan ardışık sayı, diğerleri bildirilmez (`PHP_INT_MAX`). */
    private function threshold(SecurityAlert $alert): int
    {
        if ($alert->severityLevel() === AlertSeverity::Critical) {
            return 1;
        }

        return in_array($alert->alertKey(), self::INFRASTRUCTURE, true)
            ? max(1, (int) config('panel.realtime.notify_after_failures', 3))
            : PHP_INT_MAX;
    }

    private function advance(string $slot): int
    {
        // Sayaç süresi her turda tazelenir: kesinti günlerce sürse de aynı kesinti yeniden "ilk" sayılmaz.
        $streak = (int) Cache::get($this->streakKey($slot), 0) + 1;
        Cache::put($this->streakKey($slot), $streak, self::STREAK_TTL_SECONDS);

        return $streak;
    }

    /**
     * Kalkan uyarıların sayacını sıfırlar; böylece yeniden belirirse yeni kesinti sayılır. Önceki turun etkin
     * uyarı kümesi önbellekte tutulur.
     *
     * @param  array<string, true>  $active
     */
    private function forgetResolved(array $active): void
    {
        foreach ((array) Cache::get(self::ACTIVE_KEY, []) as $slot) {
            if (! isset($active[$slot])) {
                Cache::forget($this->streakKey((string) $slot));
                Cache::forget($this->sentKey((string) $slot));
            }
        }

        Cache::put(self::ACTIVE_KEY, array_keys($active), self::STREAK_TTL_SECONDS);
    }

    private function send(SecurityAlert $alert, string $slot): bool
    {
        try {
            $result = $this->dispatcher->dispatch(NotificationEvent::SystemHealthCheckFailed, [
                'dedupe' => 'security-alert:'.$slot.':'.now()->format('YmdH'),
                'data' => ['check.name' => $alert->title(), 'reason' => $alert->message()],
            ]);

            return ! $result->failed;
        } catch (Throwable $exception) {
            Log::warning('dashboard.security_alert_notify_failed', ['alert' => $alert->key, 'exception' => $exception::class]);

            return false;
        }
    }

    private function streakKey(string $slot): string
    {
        return 'dashboard:alert:streak:'.$slot;
    }

    private function sentKey(string $slot): string
    {
        return 'dashboard:alert:sent:'.$slot;
    }
}
