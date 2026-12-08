<?php

namespace App\Filament\Widgets\Support;

/** Taleplerin queue boyutuna göre dağılımı. */
class ReportQueueChart extends ReportBreakdownChart
{
    protected static bool $isDiscovered = false;

    protected function dimension(): string
    {
        return 'queue';
    }
}
