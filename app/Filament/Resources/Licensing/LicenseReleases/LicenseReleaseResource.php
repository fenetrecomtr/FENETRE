<?php

namespace App\Filament\Resources\Licensing\LicenseReleases;

use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Licensing\LicenseReleases\Pages\CreateLicenseRelease;
use App\Filament\Resources\Licensing\LicenseReleases\Pages\EditLicenseRelease;
use App\Filament\Resources\Licensing\LicenseReleases\Pages\ListLicenseReleases;
use App\Filament\Resources\Licensing\LicenseReleases\Pages\ViewLicenseRelease;
use App\Filament\Resources\Licensing\LicenseReleases\Schemas\LicenseReleaseForm;
use App\Filament\Resources\Licensing\LicenseReleases\Schemas\LicenseReleaseInfolist;
use App\Filament\Resources\Licensing\LicenseReleases\Tables\LicenseReleasesTable;
use App\Models\LicenseRelease;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/** Sürümler: ERP güncelleme paketleri (yükleme, inceleme, imzalı yayımlama, geri çekme). */
class LicenseReleaseResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = LicenseRelease::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'version';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.licensing');
    }

    public static function getModelLabel(): string
    {
        return __('license_panel.releases.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('license_panel.releases.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return LicenseReleaseForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return LicenseReleaseInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LicenseReleasesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLicenseReleases::route('/'),
            'create' => CreateLicenseRelease::route('/create'),
            'view' => ViewLicenseRelease::route('/{record}'),
            'edit' => EditLicenseRelease::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
