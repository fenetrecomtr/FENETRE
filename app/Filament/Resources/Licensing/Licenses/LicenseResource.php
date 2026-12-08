<?php

namespace App\Filament\Resources\Licensing\Licenses;

use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\LicenseStatus;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Licensing\Licenses\Pages\CreateLicense;
use App\Filament\Resources\Licensing\Licenses\Pages\EditLicense;
use App\Filament\Resources\Licensing\Licenses\Pages\ListLicenses;
use App\Filament\Resources\Licensing\Licenses\Pages\ViewLicense;
use App\Filament\Resources\Licensing\Licenses\RelationManagers\ActivationsRelationManager;
use App\Filament\Resources\Licensing\Licenses\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Licensing\Licenses\RelationManagers\CheckLogsRelationManager;
use App\Filament\Resources\Licensing\Licenses\RelationManagers\ModuleRequestsRelationManager;
use App\Filament\Resources\Licensing\Licenses\RelationManagers\ModulesRelationManager;
use App\Filament\Resources\Licensing\Licenses\Schemas\LicenseForm;
use App\Filament\Resources\Licensing\Licenses\Schemas\LicenseInfolist;
use App\Filament\Resources\Licensing\Licenses\Tables\LicensesTable;
use App\Models\License;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/** Lisanslar: anahtar üretimi, durum, süre, alan adı bağları ve modül istisnaları. */
class LicenseResource extends Resource
{
    use UsesReadableRouteKey;

    /** Menü rozetinde "yakında dolacak" sayılan süre (gün). */
    private const EXPIRING_DAYS = 30;

    protected static ?string $model = License::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'key_hint';

    protected static int $globalSearchResultsLimit = 8;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.licensing');
    }

    public static function getModelLabel(): string
    {
        return __('license_panel.licenses.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('license_panel.licenses.plural');
    }

    /** Rozet: askıdaki ve süresi yakında dolacak etkin lisansların toplamı. */
    public static function getNavigationBadge(): ?string
    {
        $count = License::query()
            ->where(fn (Builder $query): Builder => $query
                ->where('status', LicenseStatus::Suspended)
                ->orWhere(fn (Builder $active): Builder => $active
                    ->where('status', LicenseStatus::Active)
                    ->whereBetween('expires_at', [now(), now()->addDays(self::EXPIRING_DAYS)])))
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    /** @return array<int, string> Anahtarın kendisi aranmaz; yalnız ipucu, müşteri ve not. */
    public static function getGloballySearchableAttributes(): array
    {
        return ['key_hint', 'customer.name', 'notes'];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with('customer');
    }

    /** @return array<string, string|null> */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        if (! $record instanceof License) {
            return [];
        }

        return [
            __('license_panel.fields.customer') => $record->customer?->name,
            __('license_panel.fields.status') => $record->status->getLabel(),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return LicenseForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return LicenseInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LicensesTable::configure($table);
    }

    /** Liste sorgusu: müşteri/plan eager yüklenir, aktif bağ sayısı tek sorguda sayılır (N+1 yok). */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['customer', 'plan'])
            ->withCount(['activations as active_activations_count' => fn (Builder $query): Builder => $query->where('status', ActivationStatus::Active)]);
    }

    public static function getRelations(): array
    {
        return [
            ActivationsRelationManager::class,
            ModulesRelationManager::class,
            ModuleRequestsRelationManager::class,
            CheckLogsRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLicenses::route('/'),
            'create' => CreateLicense::route('/create'),
            'view' => ViewLicense::route('/{record}'),
            'edit' => EditLicense::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
