<?php

namespace App\Services\Monitoring\Core;

use App\Enums\Monitoring\ProbeOutcome;
use App\Support\Monitoring\FlapResult;
use App\Support\Monitoring\Thresholds;

/**
 * Dalgalanma (flapping) dedektörü: Nagios/Icinga algoritması, tam sayı aritmetiğiyle.
 *
 * Son `flap_window` sonuçta her durum değişimi, en eskiden en yeniye doğrusal artan ağırlıkla (0,75 ile 1,25
 * arası) sayılır; yüzde = ağırlıklı değişim / mümkün olan en büyük ağırlıklı değişim. Başlangıç eşiği
 * ile bitiş eşiği ayrıdır (histerezis): arada kalan yüzdelerde mevcut durum korunur.
 */
class FlapDetector
{
    /**
     * @param  list<int>  $results  En eskiden en yeniye: 0 = başarılı (ok/slow), 1 = başarısız.
     */
    public function evaluate(array $results, bool $wasFlapping, Thresholds $thresholds): FlapResult
    {
        $results = array_slice($results, -$thresholds->flapWindow);

        if (count($results) < $thresholds->flapMinResults) {
            return new FlapResult(0, false, $wasFlapping, false, false);
        }

        return $this->decide($this->percent($results), $wasFlapping, $thresholds);
    }

    /**
     * Ham denetim sonuçlarını dedektörün dizisine çevirir.
     *
     * @param  list<ProbeOutcome>  $outcomes
     * @return list<int>
     */
    public function series(array $outcomes): array
    {
        return array_map(fn (ProbeOutcome $outcome): int => $outcome === ProbeOutcome::Fail ? 1 : 0, $outcomes);
    }

    /**
     * Ağırlıklı durum değişimi yüzdesi (0-100, aşağı yuvarlanmış tam sayı).
     *
     * @param  list<int>  $results
     */
    public function percent(array $results): int
    {
        $transitions = count($results) - 1;

        if ($transitions < 1) {
            return 0;
        }

        // Ağırlık k. geçiş için (3(n-2) + 2k) / (4(n-2)); ortak payda sadeleştirilip tam sayı pay kullanılır.
        $span = max(count($results) - 2, 1);
        $changed = 0;
        $total = 0;

        for ($k = 0; $k < $transitions; $k++) {
            $weight = $transitions === 1 ? 1 : 3 * $span + 2 * $k;
            $total += $weight;

            if ($results[$k + 1] !== $results[$k]) {
                $changed += $weight;
            }
        }

        return intdiv(100 * $changed, $total);
    }

    /** Yüzdeyi başlangıç/bitiş eşikleriyle karşılaştırıp durum kararını verir. */
    public function decide(int $percent, bool $wasFlapping, Thresholds $thresholds): FlapResult
    {
        if (! $wasFlapping && $percent >= $thresholds->flapStartPercent) {
            return new FlapResult($percent, true, true, true, false);
        }

        if ($wasFlapping && $percent <= $thresholds->flapStopPercent) {
            return new FlapResult($percent, true, false, false, true);
        }

        return new FlapResult($percent, true, $wasFlapping, false, false);
    }
}
