<?php

namespace App\Filament\Resources\Monitoring\Support;

use Carbon\CarbonInterface;
use Carbon\CarbonInterval;

/** Süreleri okunur biçime çevirir ("2 sa 5 dk"); dil, uygulamanın geçerli diline göre Carbon'dan gelir. */
final class DurationFormatter
{
    public static function seconds(?int $seconds): ?string
    {
        if ($seconds === null) {
            return null;
        }

        if ($seconds < 60) {
            return CarbonInterval::seconds($seconds)->locale(app()->getLocale())->forHumans(['short' => true]);
        }

        return CarbonInterval::seconds($seconds)->cascade()->locale(app()->getLocale())->forHumans(['short' => true, 'parts' => 2, 'options' => CarbonInterface::JUST_NOW]);
    }
}
