<?php

namespace App\Filament\Resources\Cms\Posts\Schemas;

use App\Enums\Cms\BlockSet;
use App\Filament\Forms\Cms\BlockBuilder;
use App\Filament\Forms\Cms\LocaleTabs;
use App\Filament\Forms\Cms\SeoSection;
use App\Filament\Forms\Cms\SlugInput;
use App\Models\Cms\Author;
use App\Models\Cms\Post;
use App\Models\Cms\PostCategory;
use App\Models\Cms\Tag;
use App\Site\Routing\SlugGuard;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/** Yazı formu: solda dil sekmeleri (başlık, adres, özet, bloklar) ve SEO; sağda sınıflandırma ile yayın durumu. */
class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Group::make([
                    LocaleTabs::make('content', fn (string $locale): array => self::localeFields($locale), 'translations.{locale}.title'),
                    SeoSection::make(),
                ])->columnSpan(['lg' => 2]),
                Group::make([self::classificationSection(), self::statusSection()])->columnSpan(['lg' => 1]),
            ]),
        ]);
    }

    /** @return list<mixed> */
    private static function localeFields(string $locale): array
    {
        $prefix = "translations.{$locale}.";
        $default = LocaleTabs::isDefault($locale);

        return [
            Hidden::make($prefix.'lock_version'),
            SlugInput::deriveFrom(
                TextInput::make($prefix.'title')
                    ->label(__('cms_panel.fields.title'))
                    ->maxLength(180)
                    ->required(fn (Get $get): bool => $default || filled($get($prefix.'lock_version'))),
                $prefix.'slug',
                $locale,
            ),
            SlugInput::make($prefix.'slug', $prefix.'title', $locale),
            Textarea::make($prefix.'excerpt')
                ->label(__('cms_panel.fields.excerpt'))
                ->rows(3)
                ->maxLength(500)
                ->columnSpanFull(),
            BlockBuilder::for($prefix.'blocks', BlockSet::Post)
                ->label(__('cms_panel.fields.blocks')),
        ];
    }

    private static function classificationSection(): Section
    {
        return Section::make(__('cms_panel.posts.classification'))
            ->icon(Heroicon::OutlinedTag)
            ->schema([
                Select::make('category_id')
                    ->label(__('cms_panel.posts.category'))
                    // Pasifleştirilmiş olsa da yazının mevcut kategorisi seçenekte kalır; aksi halde yazı kaydedilemez.
                    ->options(fn (?Post $record): array => PostCategory::query()->where(fn (Builder $query) => $query->where('is_active', true)->when($record?->category_id, fn (Builder $inner, int $id) => $inner->orWhereKey($id)))->orderBy('sort_order')->get()->mapWithKeys(fn (PostCategory $category): array => [$category->getKey() => (string) $category->getTranslation('name', config('locales.default'))])->all())
                    ->searchable()
                    ->native(false),
                Select::make('author_id')
                    ->label(__('cms_panel.posts.author'))
                    ->options(fn (?Post $record): array => Author::query()->where(fn (Builder $query) => $query->where('is_active', true)->when($record?->author_id, fn (Builder $inner, int $id) => $inner->orWhereKey($id)))->orderBy('sort_order')->pluck('name', 'id')->all())
                    ->searchable()
                    ->native(false),
                Select::make('tag_ids')
                    ->label(__('cms_panel.posts.tags'))
                    ->multiple()
                    ->options(fn (): array => Tag::query()->get()->mapWithKeys(fn (Tag $tag): array => [$tag->getKey() => (string) $tag->getTranslation('name', config('locales.default'))])->all())
                    ->searchable()
                    ->native(false)
                    ->createOptionForm([
                        TextInput::make('name')
                            ->label(__('cms_panel.posts.tag_name'))
                            ->helperText(__('cms_panel.posts.tag_name_hint', ['language' => config('locales.supported.'.config('locales.default'))]))
                            ->required()
                            ->maxLength(80),
                    ])
                    ->createOptionAction(fn (Action $action): Action => $action->visible(fn (): bool => Gate::allows('create', Tag::class)))
                    ->createOptionUsing(fn (array $data): int => self::createTag((string) $data['name'])),
                Toggle::make('is_featured')->label(__('cms_panel.posts.featured')),
            ]);
    }

    private static function statusSection(): Section
    {
        return Section::make(__('cms_panel.pages.publication'))
            ->icon(Heroicon::OutlinedRocketLaunch)
            ->visible(fn (?object $record): bool => $record !== null)
            ->schema([
                View::make('filament.cms.status-panel')->viewData(fn (?object $record): array => ['record' => $record]),
            ]);
    }

    /** Hızlı etiket: ad ve adres varsayılan dilde, diğer dillerde yayımlanana dek boş (etiket o dilde yayımlanmaz). */
    private static function createTag(string $name): int
    {
        Gate::authorize('create', Tag::class);

        $locale = (string) config('locales.default');

        $tag = Tag::query()->create([
            'name' => [$locale => trim($name)],
            'slug' => [$locale => app(SlugGuard::class)->slugify($name, $locale)],
        ]);

        return $tag->getKey();
    }
}
