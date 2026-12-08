<?php

namespace App\Support\Dashboard\Security;

use App\Auth\Permission;
use App\Models\Dashboard\DashboardAlertDismissal;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;

/**
 * Bir güvenlik uyarısını kullanıcı için erteler. Yetki `security_alerts.dismiss`; kritik uyarı en çok 24 saat
 * ertelenebilir (kalıcı gizlenemez), diğerleri en çok 30 gün.
 */
final class SecurityAlertSnoozer
{
    public function __construct(private readonly SecurityAdvisor $advisor) {}

    /**
     * @return Carbon Ertelemenin bitiş zamanı.
     *
     * @throws AuthorizationException
     */
    public function snooze(User $user, SecurityAlertKey $key, int $hours): Carbon
    {
        if (! $user->hasPermission(Permission::SecurityAlertsDismiss)) {
            throw new AuthorizationException;
        }

        $alert = collect($this->advisor->alerts())->first(fn ($candidate): bool => $candidate->key === $key->value);
        // Şu an tetiklenmeyen uyarı sonradan kritik olabilir: önceden uzun erteleme (24 saat sınırını aşma) kapalıdır.
        $limit = ($alert?->severityLevel() ?? AlertSeverity::Critical)->maxSnoozeHours();
        $until = now()->addHours(max(1, min($hours, $limit)));

        DashboardAlertDismissal::query()->updateOrCreate(
            ['user_id' => $user->getKey(), 'alert_key' => $key->value],
            ['snoozed_until' => $until, 'created_at' => now()],
        );

        return $until;
    }

    /** Süresi dolmuş erteleme kayıtlarını siler; silinen sayıyı döndürür. */
    public function prune(): int
    {
        return DashboardAlertDismissal::query()->where('snoozed_until', '<=', now())->delete();
    }
}
