<?php

namespace App\Support\Dashboard\Security;

use App\Enums\Licensing\ReleaseStatus;
use App\Models\LicenseRelease;
use App\Support\Dashboard\Rows\SecurityAlert;

/** Yayında olduğu halde özeti (SHA-256) veya imzası eksik sürüm: istemciler paketi doğrulayamaz. */
final class UnsignedReleaseCheck implements SecurityCheck
{
    public function evaluate(): ?SecurityAlert
    {
        $count = LicenseRelease::query()
            ->where('status', ReleaseStatus::Published->value)
            ->where(fn ($query) => $query->whereNull('sha256')->orWhereNull('signature'))
            ->count();

        return $count === 0
            ? null
            : new SecurityAlert(SecurityAlertKey::UnsignedRelease->value, AlertSeverity::Critical->value, 'unsigned', params: ['count' => $count]);
    }
}
