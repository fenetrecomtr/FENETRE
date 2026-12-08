<?php

namespace App\Filament\Widgets\Support;

use App\Services\Support\Reports\ReportFilter;
use App\Services\Support\Reports\ReportFilterFactory;
use App\Services\Support\Reports\SupportReportService;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/** Rapor bileşenlerinin ortak yardımcıları: sayfa süzgecini `ReportFilter`'a çevirir ve okuma servisini verir. */
trait ReportFilterAccess
{
    use InteractsWithPageFilters;

    protected function reportFilter(): ReportFilter
    {
        return ReportFilterFactory::fromState($this->pageFilters);
    }

    protected function reports(): SupportReportService
    {
        return app(SupportReportService::class);
    }
}
