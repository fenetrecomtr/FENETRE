<?php

namespace App\Filament\Resources\Monitoring\Monitors;

use App\Enums\Monitoring\HealthState;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Monitoring\Monitors\Pages\CreateMonitor;
use App\Filament\Resources\Monitoring\Monitors\Pages\EditMonitor;
use App\Filament\Resources\Monitoring\Monitors\Pages\ListMonitors;
use App\Filament\Resources\Monitoring\Monitors\Pages\ViewMonitor;
use App\Filament\Resources\Monitoring\Monitors\RelationManagers\IncidentsRelationManager;
use App\Filament\Resources\Monitoring\Monitors\RelationManagers\MaintenanceWindowsRelationManager;
use App\Filament\Resources\Monitoring\Monitors\RelationManagers\ProbeResultsRelationManager;
use App\Filament\Resources\Monitoring\Monitors\RelationManagers\StateChangesRelationManager;
use App\Filament\Resources\Monitoring\Monitors\Schemas\MonitorForm;
use App\Filament\Resources\Monitoring\Monitors\Schemas\MonitorInfolist;
use App\Filament\Resources\Monitoring\Monitors\Tables\MonitorsTable;
use App\Models\Monitoring\InstallationMonitor;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Kurulum Durumu: satılan her kurulumun sağlığı (Çalışıyor / Yavaşlayan / Kapalı / Bayat / Dalgalı), manuel ve
 * otomatik (lisans) izleyiciler. Durum alanlarını yalnız izleme motoru yazar; bu ekranlar yapılandırmayı düzenler.
 */
class MonitorResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = InstallationMonitor::class;

    protected static ?string $slug = 'monitors';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static ?int $navigationSort = 10;

    protected static int $globalSearchResultsLimit = 8;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.monitoring');
    }

    public static function getModelLabel(): string
    {
        return __('monitoring_panel.monitors.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('monitoring_panel.monitors.plural');
    }

    /** Menü rozeti: kapalı + bayat + dalgalı kurulum sayısı; yoksa rozet görünmez. */
    public static function getNavigationBadge(): ?string
    {
        $count = InstallationMonitor::query()->whereIn('state', [HealthState::Down, HealthState::Stale, HealthState::Flapping])->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    /** @return array<int, string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['installation.label', 'installation.domain', 'installation.customer.name'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return $record instanceof InstallationMonitor ? $record->installation->label : (string) $record->getKey();
    }

    /** @return array<string, string|null> */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        if (! $record instanceof InstallationMonitor) {
            return [];
        }

        return array_filter([
            __('monitoring_panel.fields.state') => $record->state->getLabel(),
            __('monitoring_panel.fields.customer') => $record->installation?->customer?->name,
            __('monitoring_panel.fields.domain') => $record->installation?->domain,
        ]);
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['installation.customer']);
    }

    public static function form(Schema $schema): Schema
    {
        return MonitorForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MonitorInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MonitorsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            StateChangesRelationManager::class,
            IncidentsRelationManager::class,
            ProbeResultsRelationManager::class,
            MaintenanceWindowsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMonitors::route('/'),
            'create' => CreateMonitor::route('/create'),
            'view' => ViewMonitor::route('/{record}'),
            'edit' => EditMonitor::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
