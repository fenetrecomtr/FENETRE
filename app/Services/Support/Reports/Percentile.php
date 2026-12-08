<?php

namespace App\Services\Support\Reports;

/** En yakın sıra (nearest-rank) yüzdelik hesabı; tam sayı saniyeler için deterministiktir. */
final class Percentile
{
    /**
     * @param  list<int>  $values
     */
    public static function of(array $values, int $percentile): ?int
    {
        if ($values === []) {
            return null;
        }

        sort($values);
        $rank = (int) ceil($percentile / 100 * count($values));

        return $values[max(0, min(count($values), $rank) - 1)];
    }
}
