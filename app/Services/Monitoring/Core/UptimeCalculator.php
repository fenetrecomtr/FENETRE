<?php

namespace App\Services\Monitoring\Core;

use App\Support\Monitoring\UptimeCounts;
use App\Support\Monitoring\UptimeReport;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Sayım tabanlı uptime: `(ok + slow) / (toplam - bakım)`. Hesap `brick/math` ile yapılır, yüzde 3 ondalığa
 * AŞAĞI yuvarlanır (99,9996 -> 99,999; yanlışlıkla %100 görünmez). Bakımdaki sonuçlar paydaya girmez;
 * bayat, duraklatılmış ve beklemedeki aralıklar zaten sonuç üretmediği için paydada yer almaz — bunun yerine
 * `kapsama` (sayılan / beklenen) raporlanır ve %90'ın altı "yetersiz veri" sayılır.
 */
class UptimeCalculator
{
    /** Kapsamanın altında "yetersiz veri" uyarısı verilen yüzde. */
    public const MIN_COVERAGE_PERCENT = 90;

    /**
     * @param  int  $expected  Dönem boyunca beklenen denetim sayısı (dönem / aralık); 0 ise kapsama hesaplanmaz.
     */
    public function calculate(UptimeCounts $counts, int $expected, bool $degradedCountsAsDowntime = false): UptimeReport
    {
        $counted = $counts->counted();
        $coverage = $expected > 0 ? $this->coverage($counted, $expected) : null;

        if ($counted === 0) {
            return new UptimeReport(null, 0, $expected, $coverage, true);
        }

        $available = $degradedCountsAsDowntime ? $counts->ok : $counts->ok + $counts->slow;
        $percentage = BigDecimal::of($available)
            ->multipliedBy(100)
            ->dividedBy($counted, 3, RoundingMode::Down);

        $insufficient = $coverage !== null
            && BigDecimal::of($coverage)->isLessThan(self::MIN_COVERAGE_PERCENT);

        return new UptimeReport((string) $percentage, $counted, $expected, $coverage, $insufficient);
    }

    /** Kapsama yüzdesi (en çok %100, aşağı yuvarlanmış 3 ondalık). */
    private function coverage(int $counted, int $expected): string
    {
        $coverage = BigDecimal::of(min($counted, $expected))
            ->multipliedBy(100)
            ->dividedBy($expected, 3, RoundingMode::Down);

        return (string) $coverage;
    }
}
