<?php

namespace App\Filament\Resources\Cms\Profiles;

use App\Enums\Cms\BlockSet;
use App\Enums\Cms\CatalogSubject;
use App\Filament\Forms\Cms\BlockBuilder;
use App\Filament\Forms\Cms\LocaleTabs;
use App\Filament\Forms\Cms\SeoSection;
use App\Filament\Forms\Cms\SlugInput;
use App\Filament\Resources\Cms\CmsResource;
use App\Filament\Resources\Cms\Profiles\Pages\CreateCatalogProfile;
use App\Filament\Resources\Cms\Profiles\Pages\EditCatalogProfile;
use App\Filament\Resources\Cms\Profiles\Pages\ListCatalogProfiles;
use App\Filament\Resources\Cms\RelationManagers\RevisionsRelationManager;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Cms\CatalogProfile;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Plan ve modül tanıtım sayfaları (katalog profili): dil başına başlık, adres, slogan, özet, özellik listesi ve bloklar.
 * Profil tek bir plana ya da modüle bağlanır (oluşturulduktan sonra değişmez); plan/modül pasifken yayımlanamaz.
 */
class CatalogProfileResource extends CmsResource
{
    use UsesReadableRouteKey;

    protected static ?string $model = CatalogProfile::class;

    protected static string $labelFile = 'cms_manage';

    protected static string $labelGroup = 'profiles';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 25;

    protected static function recordTitle(Model $record): string
    {
        return $record instanceof CatalogProfile ? self::subjectName($record) : '';
    }

    /** Bağlı plan/modülün varsayılan dildeki adı. */
    public static function subjectName(CatalogProfile $profile): string
    {
        $name = $profile->subject()?->getTranslation('name', (string) config('locales.default'));

        return (string) ($name ?: $profile->profilable_type->value.' #'.$profile->profilable_id);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Group::make([
                    LocaleTabs::make('content', fn (string $locale): array => self::localeFields($locale), 'translations.{locale}.headline'),
                    SeoSection::make('translations.{locale}.headline'),
                ])->columnSpan(['lg' => 2])->visibleOn('edit'),
                Group::make([self::subjectSection(), self::statusSection()])->columnSpan(['lg' => 1]),
            ]),
        ]);
    }

    /** @return list<mixed> */
    private static function localeFields(string $locale): array
    {
        $prefix = "translations.{$locale}.";

        return [
            Hidden::make($prefix.'lock_version'),
            SlugInput::deriveFrom(
                TextInput::make($prefix.'headline')
                    ->label(__('cms_manage.profiles.headline'))
                    ->maxLength(180)
                    ->required(fn (Get $get): bool => LocaleTabs::isDefault($locale) || filled($get($prefix.'lock_version'))),
                $prefix.'slug',
                $locale,
            ),
            SlugInput::make($prefix.'slug', $prefix.'headline', $locale),
            TextInput::make($prefix.'tagline')->label(__('cms_manage.profiles.tagline'))->maxLength(200)->columnSpanFull(),
            Textarea::make($prefix.'summary')->label(__('cms_panel.fields.summary'))->rows(2)->maxLength(500)->columnSpanFull(),
            Repeater::make($prefix.'features')
                ->label(__('cms_manage.profiles.features'))
                ->schema([
                    TextInput::make('title')->label(__('cms_manage.profiles.feature_title'))->maxLength(120)->required(),
                    Textarea::make('text')->label(__('cms_manage.profiles.feature_text'))->rows(2)->maxLength(300),
                ])
                ->defaultItems(0)
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                ->columnSpanFull(),
            BlockBuilder::for($prefix.'blocks', BlockSet::Catalog)->label(__('cms_panel.fields.blocks')),
        ];
    }

    private static function subjectSection(): Section
    {
        return Section::make(__('cms_manage.profiles.subject'))
            ->icon(Heroicon::OutlinedLink)
            ->schema([
                Select::make('profilable_type')
                    ->label(__('cms_manage.profiles.subject_type'))
                    ->options(collect(CatalogSubject::cases())->mapWithKeys(fn (CatalogSubject $subject): array => [$subject->value => __('cms_manage.profiles.subjects.'.$subject->value)])->all())
                    ->required()
                    ->live()
                    ->native(false)
                    ->disabledOn('edit'),
                Select::make('profilable_id')
                    ->label(__('cms_manage.profiles.subject_name'))
                    ->options(fn (Get $get, ?CatalogProfile $record): array => self::subjectOptions((string) $get('profilable_type'), $record))
                    ->required()
                    ->searchable()
                    ->native(false)
                    ->disabledOn('edit'),
            ]);
    }

    private static function statusSection(): Section
    {
        return Section::make(__('cms_panel.pages.publication'))
            ->icon(Heroicon::OutlinedRocketLaunch)
            ->visibleOn('edit')
            ->schema([
                View::make('filament.cms.status-panel')->viewData(fn (?CatalogProfile $record): array => ['record' => $record]),
            ]);
    }

    /**
     * Henüz profili olmayan plan/modüller (`kimlik => ad`); düzenlenen profilin kendi konusu listede kalır.
     *
     * @return array<int, string>
     */
    private static function subjectOptions(string $type, ?CatalogProfile $record = null): array
    {
        $subject = CatalogSubject::tryFrom($type);

        if ($subject === null) {
            return [];
        }

        $taken = CatalogProfile::query()->where('profilable_type', $subject->value)->when($record?->exists, fn (Builder $query) => $query->whereKeyNot($record->getKey()))->pluck('profilable_id')->all();

        return $subject->modelClass()::query()->whereNotIn('id', $taken)->get()
            ->mapWithKeys(fn (Model $record): array => [(int) $record->getKey() => (string) $record->getTranslation('name', (string) config('locales.default'))])
            ->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['translations' => fn ($rows) => $rows->select(['id', 'profile_id', 'locale', 'headline', 'status', 'published_at', 'scheduled_at'])])
                ->afterQuery(fn ($profiles) => CatalogProfile::preloadSubjects($profiles)))
            ->columns([
                TextColumn::make('subject')->label(__('cms_manage.profiles.subject_name'))->state(fn (CatalogProfile $record): string => self::subjectName($record)),
                TextColumn::make('profilable_type')->label(__('cms_manage.profiles.subject_type'))->badge()->formatStateUsing(fn (CatalogSubject $state): string => __('cms_manage.profiles.subjects.'.$state->value)),
                ViewColumn::make('statuses')->label(__('cms_panel.fields.status'))->view('filament.cms.status-badges')->viewData(fn (CatalogProfile $record): array => ['translations' => $record->translations]),
            ])
            ->defaultSort('id')
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RevisionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCatalogProfiles::route('/'),
            'create' => CreateCatalogProfile::route('/create'),
            'edit' => EditCatalogProfile::route('/{record}/edit'),
        ];
    }
}
