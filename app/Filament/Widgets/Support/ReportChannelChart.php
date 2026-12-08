<?php

namespace App\Filament\Widgets\Support;

/** Taleplerin channel boyutuna göre dağılımı. */
class ReportChannelChart extends ReportBreakdownChart
{
    protected static bool $isDiscovered = false;

    protected function dimension(): string
    {
        return 'channel';
    }
}
