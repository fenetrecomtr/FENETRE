<?php

namespace App\Filament\Resources\Cms\Categories;

use App\Filament\Forms\Cms\LocaleTabs;
use App\Filament\Forms\Cms\SeoSection;
use App\Filament\Forms\Cms\SlugInput;
use App\Filament\Resources\Cms\Categories\Pages\CreatePostCategory;
use App\Filament\Resources\Cms\Categories\Pages\EditPostCategory;
use App\Filament\Resources\Cms\Categories\Pages\ListPostCategories;
use App\Filament\Resources\Cms\CmsResource;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Cms\PostCategory;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/** Blog kategorileri: dil başına ad, adres ve açıklama; bir dilde adres yoksa kategori o dilde yayımlanmaz. */
class PostCategoryResource extends CmsResource
{
    use UsesReadableRouteKey;

    protected static ?string $model = PostCategory::class;

    protected static string $labelGroup = 'categories';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static ?int $navigationSort = 30;

    protected static function recordTitle(Model $record): string
    {
        return $record instanceof PostCategory ? (string) $record->getTranslation('name', config('locales.default')) : '';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Group::make([
                    LocaleTabs::make('content', fn (string $locale): array => [
                        SlugInput::deriveFrom(
                            TextInput::make("name.{$locale}")
                                ->label(__('cms_panel.fields.name'))
                                ->maxLength(120)
                                ->required(LocaleTabs::isDefault($locale)),
                            "slug.{$locale}",
                            $locale,
                        ),
                        SlugInput::make("slug.{$locale}", "name.{$locale}", $locale),
                        Textarea::make("description.{$locale}")->label(__('cms_panel.fields.description'))->rows(3)->maxLength(500)->columnSpanFull(),
                    ], 'name.{locale}'),
                    SeoSection::make('name.{locale}'),
                ])->columnSpan(['lg' => 2]),
                Group::make([
                    Section::make(__('cms_panel.categories.settings'))->schema([
                        TextInput::make('key')
                            ->label(__('cms_panel.fields.key'))
                            ->helperText(__('cms_panel.helpers.key'))
                            ->required()
                            ->maxLength(60)
                            ->regex('/^[a-z0-9_]+$/')
                            ->unique(table: PostCategory::class, ignoreRecord: true),
                        TextInput::make('sort_order')->label(__('cms_panel.fields.sort_order'))->numeric()->integer()->minValue(0)->default(0),
                        Toggle::make('is_active')->label(__('cms_panel.fields.is_active'))->default(true),
                    ]),
                ])->columnSpan(['lg' => 1]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('cms_panel.fields.name'))->state(fn (PostCategory $record): string => self::recordTitle($record))->searchable(query: fn (Builder $query, string $search): Builder => $query->where(fn (Builder $inner) => $inner->where('key', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))),
                TextColumn::make('key')->label(__('cms_panel.fields.key'))->fontFamily('mono')->searchable(),
                TextColumn::make('posts_count')->label(__('cms_panel.categories.posts'))->counts('posts'),
                IconColumn::make('is_active')->label(__('cms_panel.fields.is_active'))->boolean(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([TrashedFilter::make()])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make(), RestoreBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPostCategories::route('/'),
            'create' => CreatePostCategory::route('/create'),
            'edit' => EditPostCategory::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
