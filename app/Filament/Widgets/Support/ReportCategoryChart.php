<?php

namespace App\Filament\Widgets\Support;

/** Taleplerin category boyutuna göre dağılımı. */
class ReportCategoryChart extends ReportBreakdownChart
{
    protected static bool $isDiscovered = false;

    protected function dimension(): string
    {
        return 'category';
    }
}
