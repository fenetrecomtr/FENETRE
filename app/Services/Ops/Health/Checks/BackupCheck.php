<?php

namespace App\Services\Ops\Health\Checks;

use App\Models\Ops\BackupRun;
use App\Services\Ops\Backup\BackupStatus;
use App\Services\Ops\Backup\BackupType;
use App\Services\Ops\Health\HealthCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthResult;

/**
 * Yedek tazeliği: son başarılı veritabanı yedeğinin yaşı (36 saat uyarı, 72 saat kritik) ve son geri yükleme
 * doğrulamasının yaşı (8 günden eskiyse uyarı). Doğrulanamayan yedek "yedek var" sayılsa da güven vermez.
 */
final class BackupCheck implements HealthCheck
{
    private const WARNING_HOURS = 36;

    private const CRITICAL_HOURS = 72;

    private const VERIFY_WARNING_DAYS = 8;

    public function key(): HealthCheckKey
    {
        return HealthCheckKey::Backup;
    }

    public function run(): HealthResult
    {
        $last = BackupRun::query()
            ->where('type', BackupType::Database)
            ->whereIn('status', [BackupStatus::Succeeded, BackupStatus::Verified, BackupStatus::VerifyFailed])
            ->latest('started_at')
            ->first();

        if ($last === null) {
            return HealthResult::critical('none');
        }

        $ageHours = (int) $last->started_at->diffInHours(now(), true);
        $lastVerified = BackupRun::query()->where('type', BackupType::Database)->where('status', BackupStatus::Verified)->max('verified_at');
        $verifyAgeDays = $lastVerified === null ? null : (int) now()->parse($lastVerified)->diffInDays(now(), true);
        $metrics = ['last_backup_age_hours' => $ageHours, 'last_verified_age_days' => $verifyAgeDays];

        return match (true) {
            $ageHours >= self::CRITICAL_HOURS => HealthResult::critical('stale', $metrics),
            $last->status === BackupStatus::VerifyFailed => HealthResult::critical('verify_failed', $metrics),
            $ageHours >= self::WARNING_HOURS => HealthResult::warning('stale', $metrics),
            $verifyAgeDays === null || $verifyAgeDays >= self::VERIFY_WARNING_DAYS => HealthResult::warning('unverified', $metrics),
            default => HealthResult::ok('ok', $metrics),
        };
    }
}
