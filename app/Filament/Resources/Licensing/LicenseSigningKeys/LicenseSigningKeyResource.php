<?php

namespace App\Filament\Resources\Licensing\LicenseSigningKeys;

use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Licensing\LicenseSigningKeys\Pages\ListLicenseSigningKeys;
use App\Filament\Resources\Licensing\LicenseSigningKeys\Schemas\LicenseSigningKeyInfolist;
use App\Filament\Resources\Licensing\LicenseSigningKeys\Tables\LicenseSigningKeysTable;
use App\Models\LicenseSigningKey;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** İmza Anahtarları: yalnız Sahip. Genel anahtar ve rotasyon durumu görünür; özel anahtar hiçbir yerde yoktur. */
class LicenseSigningKeyResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = LicenseSigningKey::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 90;

    protected static ?string $recordTitleAttribute = 'kid';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.system');
    }

    public static function getModelLabel(): string
    {
        return __('license_panel.signing_keys.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('license_panel.signing_keys.plural');
    }

    public static function infolist(Schema $schema): Schema
    {
        return LicenseSigningKeyInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LicenseSigningKeysTable::configure($table);
    }

    /** Bağlı lisans sayısı tek sorguda sayılır (N+1 yok). */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('licenses');
    }

    public static function getPages(): array
    {
        return ['index' => ListLicenseSigningKeys::route('/')];
    }
}
