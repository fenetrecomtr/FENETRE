<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Auth\Permission;
use App\Enums\CustomerStatus;
use App\Enums\CustomerType;
use App\Filament\Actions\SavedFilterActions;
use App\Filament\Exports\CustomerExporter;
use App\Filament\Imports\CustomerImporter;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    /** Kayıtlı filtrelerin ait olduğu liste anahtarı. */
    public const FILTER_SCOPE = 'customers';

    protected function getHeaderActions(): array
    {
        return [
            SavedFilterActions::make(self::FILTER_SCOPE),
            ImportAction::make()->label(__('transfers.import_action'))->importer(CustomerImporter::class)->maxRows(2000)->authorize(Permission::CustomersImport),
            ExportAction::make()->label(__('transfers.export_action'))->exporter(CustomerExporter::class)->authorize(Permission::CustomersExport),
            CreateAction::make(),
        ];
    }

    /**
     * Hızlı sekmeler: Tümü / Aktif / Pasif / Kuruluşlar / Kişiler (silinmemiş kayıt sayılarıyla).
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $counts = Customer::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(status = ?) as active', [CustomerStatus::Active->value])
            ->selectRaw('SUM(status = ?) as passive', [CustomerStatus::Passive->value])
            ->selectRaw('SUM(type = ?) as organizations', [CustomerType::Organization->value])
            ->selectRaw('SUM(type = ?) as individuals', [CustomerType::Individual->value])
            ->toBase()
            ->first();

        return [
            'all' => Tab::make(__('filters.tabs.all'))->badge((int) $counts->total),
            'active' => Tab::make(__('filters.tabs.active'))
                ->badge((int) $counts->active)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', CustomerStatus::Active)),
            'passive' => Tab::make(__('filters.tabs.passive'))
                ->badge((int) $counts->passive)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', CustomerStatus::Passive)),
            'organizations' => Tab::make(__('filters.tabs.organizations'))
                ->badge((int) $counts->organizations)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('type', CustomerType::Organization)),
            'individuals' => Tab::make(__('filters.tabs.individuals'))
                ->badge((int) $counts->individuals)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('type', CustomerType::Individual)),
        ];
    }
}
