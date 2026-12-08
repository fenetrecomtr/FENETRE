<?php

namespace App\Support\Dashboard\Security;

use App\Support\Dashboard\Rows\SecurityAlert;
use Illuminate\Support\Facades\DB;

/** Son bir saatteki hatalı parola denemesi sayısı eşiği aşarsa uyarır (kaba kuvvet/parola deneme saldırısı belirtisi). */
final class FailedLoginSpikeCheck implements SecurityCheck
{
    /** Uyarı ve kritik eşikler (son 1 saatteki hatalı deneme). */
    public const WARNING_THRESHOLD = 25;

    public const CRITICAL_THRESHOLD = 100;

    public function evaluate(): ?SecurityAlert
    {
        $count = DB::table('login_attempts')->where('outcome', 'bad_credentials')->where('created_at', '>=', now()->subHour())->count();

        if ($count < self::WARNING_THRESHOLD) {
            return null;
        }

        $severity = $count >= self::CRITICAL_THRESHOLD ? AlertSeverity::Critical : AlertSeverity::Warning;

        return new SecurityAlert(SecurityAlertKey::FailedLogins->value, $severity->value, 'spike', params: ['count' => $count]);
    }
}
