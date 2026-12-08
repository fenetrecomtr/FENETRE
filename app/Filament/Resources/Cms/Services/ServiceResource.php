<?php

namespace App\Filament\Resources\Cms\Services;

use App\Enums\Cms\PageKind;
use App\Filament\Resources\Cms\CmsResource;
use App\Filament\Resources\Cms\Concerns\UsesSlugRouteKey;
use App\Filament\Resources\Cms\Pages\Schemas\PageForm;
use App\Filament\Resources\Cms\Pages\Tables\PagesTable;
use App\Filament\Resources\Cms\RelationManagers\RevisionsRelationManager;
use App\Filament\Resources\Cms\Services\Navigation\ServiceNavigation;
use App\Filament\Resources\Cms\Services\Pages\CreateService;
use App\Filament\Resources\Cms\Services\Pages\EditService;
use App\Filament\Resources\Cms\Services\Pages\ListServices;
use App\Models\Cms\Page;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Hizmetler: kendi menü grubu, listesi ve yayın akışı olan sayfa ağacı (çatı > alt çatı > alt sayfa).
 * Veri `cms_pages` tablosundaki `service` türüdür; genel "Sayfalar" ekranına girmez.
 */
class ServiceResource extends CmsResource
{
    use UsesSlugRouteKey;

    protected static ?string $model = Page::class;

    protected static string $labelGroup = 'services';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 0;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.services');
    }

    protected static function recordTitle(Model $record): string
    {
        return $record instanceof Page ? PagesTable::titleOf($record) : '';
    }

    public static function getEloquentQuery(): Builder
    {
        return static::withSlugRelations(parent::getEloquentQuery()->where('kind', PageKind::Service->value));
    }

    public static function form(Schema $schema): Schema
    {
        return PageForm::configure($schema, services: true);
    }

    public static function table(Table $table): Table
    {
        return PagesTable::configure($table, services: true);
    }

    public static function getRelations(): array
    {
        return [RevisionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }

    /** "Hizmetler" listesine ek olarak sayfa ağacını (çatı, alt çatı, alt sayfa) menüde gösterir. */
    public static function getNavigationItems(): array
    {
        return [
            ...parent::getNavigationItems(),
            ...(static::shouldRegisterNavigation() ? ServiceNavigation::items() : []),
        ];
    }

    /** Silinmiş hizmetler de kayıt sayfasında açılabilir (geri yükleme için). */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
