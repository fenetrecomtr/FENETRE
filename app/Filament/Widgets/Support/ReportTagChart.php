<?php

namespace App\Filament\Widgets\Support;

/** Taleplerin tag boyutuna göre dağılımı. */
class ReportTagChart extends ReportBreakdownChart
{
    protected static bool $isDiscovered = false;

    protected function dimension(): string
    {
        return 'tag';
    }
}
