<?php

namespace App\Filament\Resources\Monitoring\MaintenanceWindows;

use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Monitoring\MaintenanceWindows\Pages\CreateMaintenanceWindow;
use App\Filament\Resources\Monitoring\MaintenanceWindows\Pages\EditMaintenanceWindow;
use App\Filament\Resources\Monitoring\MaintenanceWindows\Pages\ListMaintenanceWindows;
use App\Filament\Resources\Monitoring\MaintenanceWindows\Schemas\MaintenanceWindowForm;
use App\Filament\Resources\Monitoring\MaintenanceWindows\Tables\MaintenanceWindowsTable;
use App\Models\Monitoring\MaintenanceWindow;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/** Bakım pencereleri: planlı bakım sırasında kurulumların durumu "Bakımda" olur ve uyarılar susturulabilir. */
class MaintenanceWindowResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = MaintenanceWindow::class;

    protected static ?string $slug = 'maintenance-windows';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.monitoring');
    }

    public static function getModelLabel(): string
    {
        return __('monitoring_panel.maintenance.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('monitoring_panel.maintenance.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return MaintenanceWindowForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MaintenanceWindowsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMaintenanceWindows::route('/'),
            'create' => CreateMaintenanceWindow::route('/create'),
            'edit' => EditMaintenanceWindow::route('/{record}/edit'),
        ];
    }
}
