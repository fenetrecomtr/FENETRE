<?php

namespace Tests\Support\Security;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Yük ve N+1 testlerinin ölçüm yardımcıları: sorgu sayacı ve yanıt süresi yüzdelikleri.
 * Eşikler tek yerde (`tests/Load/thresholds.php`) durur; burada yalnız ölçüm vardır.
 */
final class Measure
{
    /**
     * Verilen işlem sırasında çalışan SQL sorgu sayısı.
     *
     * @param  Closure(): mixed  $work
     */
    public static function queries(Closure $work): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $work();

            return count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
        }
    }

    /**
     * İşlemi `$times` kez çalıştırıp her çağrının süresini (ms) döndürür.
     *
     * @param  Closure(int): mixed  $work
     * @return list<float>
     */
    public static function timings(Closure $work, int $times): array
    {
        $durations = [];

        foreach (range(1, $times) as $i) {
            $started = hrtime(true);
            $work($i);
            $durations[] = (hrtime(true) - $started) / 1_000_000;
        }

        return $durations;
    }

    /**
     * Yüzdelik (0-100) değeri: en yakın sıra yöntemi.
     *
     * @param  list<float>  $values
     */
    public static function percentile(array $values, float $percent): float
    {
        sort($values);
        $rank = (int) ceil(($percent / 100) * count($values));

        return $values[max(0, min(count($values) - 1, $rank - 1))];
    }
}
