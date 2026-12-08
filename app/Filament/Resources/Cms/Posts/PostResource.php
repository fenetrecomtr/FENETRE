<?php

namespace App\Filament\Resources\Cms\Posts;

use App\Filament\Resources\Cms\CmsResource;
use App\Filament\Resources\Cms\Posts\Pages\CreatePost;
use App\Filament\Resources\Cms\Posts\Pages\EditPost;
use App\Filament\Resources\Cms\Posts\Pages\ListPosts;
use App\Filament\Resources\Cms\Posts\Schemas\PostForm;
use App\Filament\Resources\Cms\Posts\Tables\PostsTable;
use App\Filament\Resources\Cms\RelationManagers\RevisionsRelationManager;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Cms\Post;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/** Blog yazıları: kategori, etiketler, yazar, dil başına yayın/zamanlama akışı ve sürüm geçmişi. */
class PostResource extends CmsResource
{
    use UsesReadableRouteKey;

    protected static ?string $model = Post::class;

    protected static string $labelGroup = 'posts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?int $navigationSort = 20;

    protected static function recordTitle(Model $record): string
    {
        return $record instanceof Post ? PostsTable::titleOf($record) : '';
    }

    public static function form(Schema $schema): Schema
    {
        return PostForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PostsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [RevisionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }

    /** Silinmiş yazılar da kayıt sayfasında açılabilir (geri yükleme için). */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
