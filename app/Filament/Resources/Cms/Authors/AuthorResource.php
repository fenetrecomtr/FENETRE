<?php

namespace App\Filament\Resources\Cms\Authors;

use App\Filament\Forms\Cms\LocaleTabs;
use App\Filament\Forms\Cms\SeoSection;
use App\Filament\Forms\Cms\SlugInput;
use App\Filament\Resources\Cms\Authors\Pages\CreateAuthor;
use App\Filament\Resources\Cms\Authors\Pages\EditAuthor;
use App\Filament\Resources\Cms\Authors\Pages\ListAuthors;
use App\Filament\Resources\Cms\CmsResource;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Cms\Author;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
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

/** Blog yazarları: kamuya açık kimlik (panel kullanıcısından ayrıdır; bağ isteğe bağlıdır). */
class AuthorResource extends CmsResource
{
    use UsesReadableRouteKey;

    protected static ?string $model = Author::class;

    protected static string $labelGroup = 'authors';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?int $navigationSort = 50;

    protected static function recordTitle(Model $record): string
    {
        return $record instanceof Author ? $record->name : '';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Group::make([
                    Section::make(__('cms_panel.authors.profile'))->columns(2)->schema([
                        SlugInput::deriveFrom(
                            TextInput::make('name')->label(__('cms_panel.fields.name'))->required()->maxLength(120),
                            'slug',
                            (string) config('locales.default'),
                        ),
                        SlugInput::make('slug', 'name', (string) config('locales.default'))
                            ->required()
                            ->unique(table: Author::class, ignoreRecord: true),
                        TagsInput::make('same_as')
                            ->label(__('cms_panel.authors.same_as'))
                            ->helperText(__('cms_panel.authors.same_as_hint'))
                            ->nestedRecursiveRules(['url', 'max:2048'])
                            ->columnSpanFull(),
                    ]),
                    LocaleTabs::make('content', fn (string $locale): array => [
                        TextInput::make("job_title.{$locale}")->label(__('cms_panel.authors.job_title'))->maxLength(120),
                        Textarea::make("bio.{$locale}")->label(__('cms_panel.authors.bio'))->rows(4)->maxLength(1000)->columnSpanFull(),
                    ], 'bio.{locale}'),
                    SeoSection::make('name'),
                ])->columnSpan(['lg' => 2]),
                Group::make([
                    Section::make(__('cms_panel.authors.settings'))->schema([
                        Select::make('user_id')
                            ->label(__('cms_panel.authors.user'))
                            ->helperText(__('cms_panel.authors.user_hint'))
                            ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->native(false),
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
                TextColumn::make('name')->label(__('cms_panel.fields.name'))->searchable()->sortable(),
                TextColumn::make('slug')->label(__('cms_panel.fields.slug'))->fontFamily('mono'),
                TextColumn::make('posts_count')->label(__('cms_panel.authors.posts'))->counts('posts'),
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
            'index' => ListAuthors::route('/'),
            'create' => CreateAuthor::route('/create'),
            'edit' => EditAuthor::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
