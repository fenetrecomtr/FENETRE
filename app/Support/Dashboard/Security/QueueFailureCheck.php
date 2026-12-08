<?php

namespace App\Support\Dashboard\Security;

use App\Support\Dashboard\Rows\SecurityAlert;
use Illuminate\Support\Facades\DB;

/** Son 24 saatte başarısız olan kuyruk işleri (ödeme, e-posta, bildirim gibi arka plan işlerinin sessizce düşmesi). */
final class QueueFailureCheck implements SecurityCheck
{
    /** Bu sayıdan itibaren uyarı kritik olur. */
    public const CRITICAL_THRESHOLD = 25;

    public function evaluate(): ?SecurityAlert
    {
        $count = DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count();

        if ($count === 0) {
            return null;
        }

        $severity = $count >= self::CRITICAL_THRESHOLD ? AlertSeverity::Critical : AlertSeverity::Warning;

        return new SecurityAlert(SecurityAlertKey::FailedJobs->value, $severity->value, 'failed', params: ['count' => $count]);
    }
}
