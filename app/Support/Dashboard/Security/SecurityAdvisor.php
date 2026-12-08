<?php

namespace App\Support\Dashboard\Security;

use App\Models\Dashboard\DashboardAlertDismissal;
use App\Models\User;
use App\Support\Dashboard\Rows\SecurityAlert;
use Throwable;

/**
 * Güvenlik danışmanı: kayıtlı denetimleri çalıştırır ve ciddiyete göre sıralı uyarı listesi üretir.
 * Uyarılar hesaplanır (tablo yoktur); yalnız bir kullanıcının "ertele" kaydı `dashboard_alert_dismissals`'ta tutulur.
 * Bir denetim istisna fırlatırsa `report()` edilir ve atlanır: tek bozuk denetim diğerlerini gizlemez.
 */
final class SecurityAdvisor
{
    /** @var list<class-string<SecurityCheck>> */
    private const CHECKS = [
        SecurityTxtExpiryCheck::class,
        SigningKeyRotationCheck::class,
        AdminMfaCoverageCheck::class,
        FailedLoginSpikeCheck::class,
        LockedAccountsCheck::class,
        UnsignedReleaseCheck::class,
        QueueFailureCheck::class,
        RealtimeHealthCheck::class,
        SearchHealthCheck::class,
        DebugModeCheck::class,
    ];

    /**
     * Tüm uyarılar (erteleme uygulanmadan), en ciddi olan önde.
     *
     * @return list<SecurityAlert>
     */
    public function alerts(): array
    {
        $alerts = [];

        foreach (self::CHECKS as $check) {
            try {
                $alert = app($check)->evaluate();
            } catch (Throwable $exception) {
                report($exception);

                continue;
            }

            if ($alert !== null) {
                $alerts[] = $alert;
            }
        }

        usort($alerts, fn (SecurityAlert $a, SecurityAlert $b): int => $b->severityLevel()->rank() <=> $a->severityLevel()->rank());

        return $alerts;
    }

    /**
     * Kullanıcının ertelemediği uyarılar. Ertelenmiş uyarı, erteleme süresi dolana kadar gizlenir.
     *
     * @param  list<SecurityAlert>  $alerts
     * @return list<SecurityAlert>
     */
    public function visibleTo(User $user, array $alerts): array
    {
        $snoozed = DashboardAlertDismissal::query()->active()->where('user_id', $user->getKey())->get()->keyBy('alert_key');

        return array_values(array_filter($alerts, function (SecurityAlert $alert) use ($snoozed): bool {
            $dismissal = $snoozed->get($alert->key);

            if ($dismissal === null) {
                return true;
            }

            // Uyarı erteleme sırasında kritik düzeye çıktıysa erteleme yalnız kritik sınırı (24 saat) kadar geçerlidir.
            $maxHours = $alert->severityLevel()->maxSnoozeHours();

            return $dismissal->snoozed_until > $dismissal->created_at->addHours($maxHours)->addMinute();
        }));
    }
}
