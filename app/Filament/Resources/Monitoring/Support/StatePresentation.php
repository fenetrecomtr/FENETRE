<?php

namespace App\Filament\Resources\Monitoring\Support;

use App\Enums\Monitoring\HealthState;
use Illuminate\Database\Grammar;

/**
 * Durumun görsel kodlaması: renk TEK başına anlam taşımaz (renk körlüğü); her durum ayrıca bir desen, ikon ve
 * metin etiketi taşır. Çizelge hücreleri renk + desen, rozetler renk + ikon + metin kullanır.
 */
final class StatePresentation
{
    /** Hücre arka planına eklenen desen (CSS `background-image`); sağlıklı durum düz renktir. */
    public static function pattern(?HealthState $state): ?string
    {
        return match ($state) {
            HealthState::Down => 'repeating-linear-gradient(45deg, rgba(255,255,255,.55) 0 2px, transparent 2px 5px)',
            HealthState::Degraded => 'repeating-linear-gradient(90deg, rgba(255,255,255,.55) 0 2px, transparent 2px 5px)',
            HealthState::Flapping => 'repeating-linear-gradient(135deg, rgba(255,255,255,.55) 0 1px, transparent 1px 4px)',
            HealthState::Stale => 'repeating-linear-gradient(0deg, rgba(255,255,255,.55) 0 2px, transparent 2px 5px)',
            default => null,
        };
    }

    /** Çizelge hücresinin arka plan sınıfı; veri yoksa nötr gri. */
    public static function cellClass(?HealthState $state): string
    {
        return $state?->dotClass() ?? 'bg-gray-200 dark:bg-white/10';
    }

    /**
     * Kötülük sırasına göre sıralayan SQL ifadesi (en kötü durum önce): `ORDER BY` içinde kullanılır.
     * Sütun adı grammar ile sarılır (tablo öneki açık olsa da doğru ad üretilir); enum değerleri dışında girdi içermez.
     * `$column` nitelikli sütun (`monitoring_monitors.state`) ya da alt sorgu takma adı olabilir.
     */
    public static function severityOrder(Grammar $grammar, string $column): string
    {
        $values = collect(HealthState::cases())
            ->sortByDesc(fn (HealthState $state): int => $state->severityRank())
            ->map(fn (HealthState $state): string => "'".$state->value."'")
            ->implode(',');

        return 'FIELD('.$grammar->wrap($column).', '.$values.')';
    }
}
