<?php

namespace App\Support\Dashboard\Security;

use App\Models\User;
use App\Support\Dashboard\Rows\SecurityAlert;

/** MFA zorunlu rollerde (`security.mfa_required_roles`) çok adımlı doğrulaması olmayan etkin hesapların SAYISI (kimlik gösterilmez). */
final class AdminMfaCoverageCheck implements SecurityCheck
{
    public function evaluate(): ?SecurityAlert
    {
        $count = User::query()
            ->where('is_active', true)
            ->whereIn('role', (array) config('security.mfa_required_roles'))
            ->whereNull('app_authentication_secret')
            ->count();

        return $count === 0
            ? null
            : new SecurityAlert(SecurityAlertKey::AdminMfa->value, AlertSeverity::Warning->value, 'uncovered', SecurityLinks::users(), ['count' => $count]);
    }
}
