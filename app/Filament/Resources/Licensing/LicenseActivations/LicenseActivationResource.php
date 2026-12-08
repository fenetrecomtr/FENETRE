<?php

namespace App\Filament\Resources\Licensing\LicenseActivations;

use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Licensing\LicenseActivations\Pages\ListLicenseActivations;
use App\Filament\Resources\Licensing\LicenseActivations\Schemas\LicenseActivationInfolist;
use App\Filament\Resources\Licensing\LicenseActivations\Tables\LicenseActivationsTable;
use App\Models\LicenseActivation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Aktivasyonlar: lisansların alan adı bağları. Salt okunur; yalnızca bağ sıfırlanabilir. */
class LicenseActivationResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = LicenseActivation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'domain';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.licensing');
    }

    public static function getModelLabel(): string
    {
        return __('license_panel.activations.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('license_panel.activations.plural');
    }

    public static function infolist(Schema $schema): Schema
    {
        return LicenseActivationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LicenseActivationsTable::configure($table);
    }

    /** Lisans, müşteri ve kurulum eager yüklenir (N+1 yok). */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['license.customer', 'installation']);
    }

    public static function getPages(): array
    {
        return ['index' => ListLicenseActivations::route('/')];
    }
}
