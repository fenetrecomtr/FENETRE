<?php

namespace App\Services\Ops\Health\Checks;

use App\Services\Ops\Health\ErrorRateCounter;
use App\Services\Ops\Health\HealthCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthResult;

/**
 * Son 5 dakikadaki hata düzeyi günlük kaydı sayısı (`ErrorRateCounter`). Eşikler `config/ops.php` içindedir; ani hata
 * artışı (örn. kötü bir sürüm) kuyruk ya da veritabanı denetimleri bozulmadan önce burada görünür.
 */
final class ErrorRateCheck implements HealthCheck
{
    /** Değerlendirilen pencere (dakika). */
    private const WINDOW_MINUTES = 5;

    public function __construct(private readonly ErrorRateCounter $counter) {}

    public function key(): HealthCheckKey
    {
        return HealthCheckKey::ErrorRate;
    }

    public function run(): HealthResult
    {
        $errors = $this->counter->recent(self::WINDOW_MINUTES);
        $metrics = ['errors_5m' => $errors];

        return match (true) {
            $errors >= (int) config('ops.logging.error_rate_critical') => HealthResult::critical('spike', $metrics),
            $errors >= (int) config('ops.logging.error_rate_warning') => HealthResult::warning('elevated', $metrics),
            default => HealthResult::ok('ok', $metrics),
        };
    }
}
