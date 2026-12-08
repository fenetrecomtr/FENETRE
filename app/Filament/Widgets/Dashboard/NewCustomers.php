<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Permission;
use App\Contracts\Dashboard\CustomerMetrics;
use App\Filament\Resources\Customers\CustomerResource;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\CustomerRow;
use Filament\Support\Icons\Heroicon;

/** En son eklenen beş müşteri. */
class NewCustomers extends MetricTableWidget
{
    private const LIMIT = 5;

    protected static ?int $sort = 100;

    protected int|string|array $columnSpan = ['default' => 1, 'md' => 6, 'xl' => 4];

    protected static function requiredPermission(): Permission
    {
        return Permission::CustomersView;
    }

    protected function refreshDomains(): array
    {
        return [DashboardDomain::Customers];
    }

    protected function heading(): string
    {
        return __('dashboard_widgets.new_customers.heading');
    }

    protected function icon(): Heroicon
    {
        return Heroicon::OutlinedUserPlus;
    }

    protected function result(): MetricResult
    {
        return app(CustomerMetrics::class)->recent(self::LIMIT);
    }

    protected function columns(): array
    {
        return [
            'name' => __('dashboard_widgets.new_customers.name'),
            'date' => __('dashboard_widgets.new_customers.date'),
        ];
    }

    /** @param  CustomerRow  $row */
    protected function present(object $row): array
    {
        return [
            'cells' => ['name' => $row->name, 'date' => $row->createdAt->isoFormat('L')],
            'url' => $this->recordUrl(CustomerResource::class, $row->publicId),
        ];
    }

    protected function emptyHeading(): string
    {
        return __('dashboard_widgets.new_customers.empty');
    }

    protected function viewAllUrl(): ?string
    {
        return $this->indexUrl(CustomerResource::class);
    }
}
