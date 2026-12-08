<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Permission;
use App\Contracts\Dashboard\ModuleRequestMetrics;
use App\Filament\Resources\Licensing\LicenseModuleRequests\LicenseModuleRequestResource;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\ModuleRequestRow;
use Filament\Support\Icons\Heroicon;

/** Müşterilerin istediği ama lisansında bulunmayan modüller için açık talepler (en çok talep edilen önde). */
class ModuleRequests extends MetricTableWidget
{
    private const LIMIT = 8;

    protected static ?int $sort = 90;

    protected static function requiredPermission(): Permission
    {
        return Permission::LicenseModuleRequestsView;
    }

    protected function refreshDomains(): array
    {
        return [DashboardDomain::ModuleRequests];
    }

    protected function heading(): string
    {
        return __('dashboard_widgets.module_requests.heading');
    }

    protected function icon(): Heroicon
    {
        return Heroicon::OutlinedPuzzlePiece;
    }

    protected function result(): MetricResult
    {
        return app(ModuleRequestMetrics::class)->open(self::LIMIT);
    }

    protected function columns(): array
    {
        return [
            'module' => __('dashboard_widgets.module_requests.module'),
            'customer' => __('dashboard_widgets.module_requests.customer'),
            'count' => __('dashboard_widgets.module_requests.count'),
            'date' => __('dashboard_widgets.module_requests.date'),
        ];
    }

    /** @param  ModuleRequestRow  $row */
    protected function present(object $row): array
    {
        return [
            'cells' => [
                'module' => $row->moduleKey,
                'customer' => $row->customerName,
                'count' => (string) $row->requestCount,
                'date' => $row->requestedAt->isoFormat('L'),
            ],
            // Talep kaynağının görüntüleme sayfası yoktur; satır düz metin kalır.
            'url' => null,
        ];
    }

    protected function emptyHeading(): string
    {
        return __('dashboard_widgets.module_requests.empty');
    }

    protected function viewAllUrl(): ?string
    {
        return $this->indexUrl(LicenseModuleRequestResource::class);
    }
}
