<?php

namespace App\Listeners\Integration;

use App\Models\User;
use App\Services\Integration\Signals\SystemSignals;
use Spatie\Activitylog\Models\Activity;

/**
 * Güvenlik günlüğüne düşen kayıtları yöneticilere giden bildirimlere çevirir: hesap kilitlenmesi (`account_locked`)
 * ve komut satırından Sahip yetkisi verilmesi (`owner_granted`). Günlük yazan kod (LoginGuard, komutlar) değişmez.
 */
final class RouteSecurityActivity
{
    public function __construct(private readonly SystemSignals $signals) {}

    public function whenCreated(Activity $activity): void
    {
        // Her etkinlik kaydı buradan geçer: ilişki sorgusu yalnız ilgilendiğimiz kayıtlar için yapılır.
        if (! in_array([$activity->log_name, $activity->event], [['auth', 'account_locked'], ['security', 'owner_granted']], true)) {
            return;
        }

        $user = $activity->subject;

        if (! $user instanceof User) {
            return;
        }

        match ([$activity->log_name, $activity->event]) {
            ['auth', 'account_locked'] => $this->signals->userLocked($user, 'user-locked-'.$user->getKey().'-'.$activity->getKey()),
            ['security', 'owner_granted'] => $this->signals->ownerGranted($user, 'owner-granted-'.$user->getKey().'-'.$activity->getKey()),
            default => null,
        };
    }
}
