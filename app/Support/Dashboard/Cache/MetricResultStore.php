<?php

namespace App\Support\Dashboard\Cache;

use App\Support\Dashboard\Direction;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\MetricState;
use App\Support\Dashboard\MetricTrend;
use App\Support\Dashboard\MonitoringSnapshot;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;

/**
 * `MetricResult` nesnelerini önbellek için metne çevirir ve geri okur. Önbellek yapılandırması nesne
 * çözmeyi (`serializable_classes`) kapalı tuttuğu için seri hale getirme burada, KAPALI bir sınıf listesiyle
 * yapılır: listede olmayan hiçbir sınıf örneklenmez.
 */
final class MetricResultStore
{
    /** @var list<class-string>|null */
    private static ?array $allowed = null;

    /** @param  MetricResult<mixed>  $result */
    public static function encode(MetricResult $result): string
    {
        return serialize($result);
    }

    /**
     * Okunamayan veya beklenmeyen içerik `null` döner (çağıran yeniden hesaplar).
     *
     * @return MetricResult<mixed>|null
     */
    public static function decode(mixed $payload): ?MetricResult
    {
        if (! is_string($payload)) {
            return null;
        }

        $value = @unserialize($payload, ['allowed_classes' => self::allowedClasses()]);

        return $value instanceof MetricResult ? $value : null;
    }

    /** @return list<class-string> */
    private static function allowedClasses(): array
    {
        if (self::$allowed !== null) {
            return self::$allowed;
        }

        $rows = [];

        foreach (glob(__DIR__.'/../Rows/*.php') ?: [] as $file) {
            $class = 'App\\Support\\Dashboard\\Rows\\'.basename($file, '.php');

            if (class_exists($class)) {
                $rows[] = $class;
            }
        }

        return self::$allowed = [
            MetricResult::class, MetricState::class, MetricTrend::class, Direction::class, MonitoringSnapshot::class,
            Money::class, CarbonImmutable::class, CarbonInterval::class, ...$rows,
        ];
    }
}
