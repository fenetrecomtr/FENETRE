<?php

namespace App\Services\Support\Reports;

use Carbon\CarbonInterval;

/** Saniyeyi arayüz dilinde kısa süreye çevirir (örn. "2 sa 15 dk"). */
final class DurationFormatter
{
    public static function short(?int $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }

        if ($seconds < 60) {
            return CarbonInterval::seconds($seconds)->locale(app()->getLocale())->forHumans(['short' => true]);
        }

        return CarbonInterval::seconds($seconds)->cascade()->locale(app()->getLocale())->forHumans(['short' => true, 'parts' => 2, 'skip' => ['weeks']]);
    }
}
