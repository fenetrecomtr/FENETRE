<?php

namespace App\Filament\Resources\Licensing\LicenseCheckLogs;

use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Licensing\LicenseCheckLogs\Pages\ListLicenseCheckLogs;
use App\Filament\Resources\Licensing\LicenseCheckLogs\Schemas\LicenseCheckLogInfolist;
use App\Filament\Resources\Licensing\LicenseCheckLogs\Tables\LicenseCheckLogsTable;
use App\Models\LicenseCheckLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Kontrol Günlüğü: lisans API çağrılarının salt-ekleme kaydı (salt okunur). */
class LicenseCheckLogResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = LicenseCheckLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.licensing');
    }

    public static function getModelLabel(): string
    {
        return __('license_panel.check_logs.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('license_panel.check_logs.plural');
    }

    public static function infolist(Schema $schema): Schema
    {
        return LicenseCheckLogInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LicenseCheckLogsTable::configure($table);
    }

    /** Lisans eager yüklenir (N+1 yok). */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('license');
    }

    public static function getPages(): array
    {
        return ['index' => ListLicenseCheckLogs::route('/')];
    }
}
