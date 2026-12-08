<?php

namespace App\Filament\Resources\Cms\Pages;

use App\Enums\Cms\PageKind;
use App\Filament\Resources\Cms\CmsResource;
use App\Filament\Resources\Cms\Concerns\UsesSlugRouteKey;
use App\Filament\Resources\Cms\Pages\Pages\CreatePage;
use App\Filament\Resources\Cms\Pages\Pages\EditPage;
use App\Filament\Resources\Cms\Pages\Pages\ListPages;
use App\Filament\Resources\Cms\Pages\Schemas\PageForm;
use App\Filament\Resources\Cms\Pages\Tables\PagesTable;
use App\Filament\Resources\Cms\RelationManagers\RevisionsRelationManager;
use App\Models\Cms\Page;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/** Genel site sayfaları: sistem sayfaları (silinemez), ürün sayfaları ve serbest sayfalar; dil başına yayın akışı. */
class PageResource extends CmsResource
{
    use UsesSlugRouteKey;

    protected static ?string $model = Page::class;

    protected static string $labelGroup = 'pages';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 10;

    protected static function recordTitle(Model $record): string
    {
        return $record instanceof Page ? PagesTable::titleOf($record) : '';
    }

    /** Hizmet sayfaları kendi ekranında (`ServiceResource`) yönetilir; genel listeye girmez. */
    public static function getEloquentQuery(): Builder
    {
        return static::withSlugRelations(parent::getEloquentQuery()->where('kind', '!=', PageKind::Service->value));
    }

    public static function form(Schema $schema): Schema
    {
        return PageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PagesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [RevisionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }

    /** Silinmiş sayfalar da kayıt sayfasında açılabilir (geri yükleme için). */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
