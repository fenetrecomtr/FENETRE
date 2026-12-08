<?php

namespace App\Support\Dashboard\Security;

use App\Models\User;
use App\Support\Dashboard\Rows\SecurityAlert;

/** Şu anda kilitli yönetici hesabı sayısı. */
final class LockedAccountsCheck implements SecurityCheck
{
    public function evaluate(): ?SecurityAlert
    {
        $count = User::query()->where('is_active', true)->where('locked_until', '>', now())->count();

        return $count === 0
            ? null
            : new SecurityAlert(SecurityAlertKey::LockedAccounts->value, AlertSeverity::Warning->value, 'locked', SecurityLinks::users(), ['count' => $count]);
    }
}
