<?php

namespace App\Services\Ops\Health\Checks;

use App\Services\Ops\Health\HealthCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kuyruk gecikmesi (yalnız `database` sürücüsü): işlenmeyi bekleyen en eski işin yaşı ve son 24 saatteki başarısız
 * iş sayısı. İşçi çalışmıyorsa en eski işin yaşı büyür; bu yüzden ayrıca işçi nabzı gerekmez.
 */
final class QueueCheck implements HealthCheck
{
    /** Bekleyen en eski iş için uyarı / kritik eşikleri (saniye). */
    private const WARNING_AGE = 120;

    private const CRITICAL_AGE = 600;

    /** Son 24 saatte başarısız iş sayısı için uyarı / kritik eşikleri. */
    private const WARNING_FAILED = 1;

    private const CRITICAL_FAILED = 20;

    public function key(): HealthCheckKey
    {
        return HealthCheckKey::Queue;
    }

    public function run(): HealthResult
    {
        $connection = (string) config('queue.default');

        if (config("queue.connections.{$connection}.driver") !== 'database') {
            return HealthResult::unknown('not_applicable');
        }

        $table = (string) config("queue.connections.{$connection}.table", 'jobs');
        $now = now()->getTimestamp();

        $oldest = DB::table($table)->whereNull('reserved_at')->where('available_at', '<=', $now)->min('available_at');
        $age = $oldest === null ? 0 : max(0, $now - (int) $oldest);
        $pending = DB::table($table)->whereNull('reserved_at')->where('available_at', '<=', $now)->count();
        $failed = Schema::hasTable('failed_jobs')
            ? DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count()
            : 0;

        $metrics = ['pending' => $pending, 'oldest_age_seconds' => $age, 'failed_24h' => $failed];

        return match (true) {
            $age >= self::CRITICAL_AGE => HealthResult::critical('backlog', $metrics),
            $failed >= self::CRITICAL_FAILED => HealthResult::critical('many_failed', $metrics),
            $age >= self::WARNING_AGE => HealthResult::warning('delayed', $metrics),
            $failed >= self::WARNING_FAILED => HealthResult::warning('failed_jobs', $metrics),
            default => HealthResult::ok('ok', $metrics),
        };
    }
}
