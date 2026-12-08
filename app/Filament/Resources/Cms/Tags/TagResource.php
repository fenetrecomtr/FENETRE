<?php

namespace App\Filament\Resources\Cms\Tags;

use App\Filament\Forms\Cms\LocaleTabs;
use App\Filament\Forms\Cms\SeoSection;
use App\Filament\Forms\Cms\SlugInput;
use App\Filament\Resources\Cms\CmsResource;
use App\Filament\Resources\Cms\Tags\Pages\CreateTag;
use App\Filament\Resources\Cms\Tags\Pages\EditTag;
use App\Filament\Resources\Cms\Tags\Pages\ListTags;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Cms\Tag;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Blog etiketleri: dil başına ad ve adres. Etiket kalıcı silinir; yazılarla bağı kendiliğinden kalkar. */
class TagResource extends CmsResource
{
    use UsesReadableRouteKey;

    protected static ?string $model = Tag::class;

    protected static string $labelGroup = 'tags';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHashtag;

    protected static ?int $navigationSort = 40;

    protected static function recordTitle(Model $record): string
    {
        return $record instanceof Tag ? (string) $record->getTranslation('name', config('locales.default')) : '';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            LocaleTabs::make('content', fn (string $locale): array => [
                SlugInput::deriveFrom(
                    TextInput::make("name.{$locale}")
                        ->label(__('cms_panel.fields.name'))
                        ->maxLength(80)
                        ->required(LocaleTabs::isDefault($locale)),
                    "slug.{$locale}",
                    $locale,
                ),
                SlugInput::make("slug.{$locale}", "name.{$locale}", $locale),
            ], 'name.{locale}'),
            SeoSection::make('name.{locale}'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('cms_panel.fields.name'))->state(fn (Tag $record): string => self::recordTitle($record))->searchable(),
                TextColumn::make('posts_count')->label(__('cms_panel.tags.posts'))->counts('posts'),
                TextColumn::make('created_at')->label(__('cms_panel.fields.created_at'))->dateTime()->sortable()->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('posts');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTags::route('/'),
            'create' => CreateTag::route('/create'),
            'edit' => EditTag::route('/{record}/edit'),
        ];
    }
}
