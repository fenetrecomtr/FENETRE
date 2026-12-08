<?php

namespace App\Filament\Resources\Licensing\LicenseModuleRequests;

use App\Enums\Licensing\ModuleRequestStatus;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Licensing\LicenseModuleRequests\Pages\ListLicenseModuleRequests;
use App\Filament\Resources\Licensing\LicenseModuleRequests\Schemas\LicenseModuleRequestInfolist;
use App\Filament\Resources\Licensing\LicenseModuleRequests\Tables\LicenseModuleRequestsTable;
use App\Models\LicenseModuleRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Modül Talepleri: ERP kurulumlarının modül satın alma talepleri; yönetici işler, silmez. */
class LicenseModuleRequestResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = LicenseModuleRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.licensing');
    }

    public static function getModelLabel(): string
    {
        return __('license_panel.module_requests.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('license_panel.module_requests.plural');
    }

    /** Rozet: işlem bekleyen (açık) talep sayısı. */
    public static function getNavigationBadge(): ?string
    {
        $count = LicenseModuleRequest::query()->where('status', ModuleRequestStatus::Open)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        return LicenseModuleRequestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LicenseModuleRequestsTable::configure($table);
    }

    /** Lisans, müşteri, modül ve işleyen kullanıcı eager yüklenir (N+1 yok). */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['license.customer', 'module', 'handler']);
    }

    public static function getPages(): array
    {
        return ['index' => ListLicenseModuleRequests::route('/')];
    }
}
