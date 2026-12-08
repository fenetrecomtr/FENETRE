<?php

namespace App\Filament\Resources\Cms\Posts\Tables;

use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Author;
use App\Models\Cms\Post;
use App\Models\Cms\PostCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Yazı listesi: başlık, kategori, yazar, dil başına durum rozetleri ve ilk yayın tarihi. */
class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Liste blokları ve arama metnini (büyük alanlar) okumaz.
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'translations' => fn ($rows) => $rows->select(['id', 'post_id', 'locale', 'title', 'slug', 'status', 'published_at', 'scheduled_at']),
                'category', 'author:id,name',
            ]))
            ->columns([
                TextColumn::make('title')
                    ->label(__('cms_panel.fields.title'))
                    ->state(fn (Post $record): string => self::titleOf($record))
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('translations', fn (Builder $rows) => $rows->where('title', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%"))),
                TextColumn::make('category')
                    ->label(__('cms_panel.posts.category'))
                    ->state(fn (Post $record): ?string => $record->category?->getTranslation('name', config('locales.default')))
                    ->placeholder('-')
                    ->badge(),
                TextColumn::make('author.name')->label(__('cms_panel.posts.author'))->placeholder('-'),
                ViewColumn::make('statuses')
                    ->label(__('cms_panel.fields.status'))
                    ->view('filament.cms.status-badges')
                    ->viewData(fn (Post $record): array => ['translations' => $record->translations]),
                IconColumn::make('is_featured')->label(__('cms_panel.posts.featured'))->boolean(),
                TextColumn::make('first_published')
                    ->label(__('cms_panel.posts.published_at'))
                    ->state(fn (Post $record) => $record->translations->whereNotNull('published_at')->min('published_at'))
                    ->dateTime()
                    ->placeholder('-'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('category_id')->label(__('cms_panel.posts.category'))->options(fn (): array => PostCategory::query()->get()->mapWithKeys(fn (PostCategory $c): array => [$c->getKey() => (string) $c->getTranslation('name', config('locales.default'))])->all()),
                SelectFilter::make('author_id')->label(__('cms_panel.posts.author'))->options(fn (): array => Author::query()->pluck('name', 'id')->all()),
                self::localeStatusFilter(),
                Filter::make('scheduled')
                    ->label(__('cms_panel.filters.scheduled'))
                    ->query(fn (Builder $query): Builder => $query->whereHas('translations', fn (Builder $rows) => $rows->where('status', PublishStatus::Scheduled->value))),
                TrashedFilter::make(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make(), RestoreBulkAction::make()]),
            ]);
    }

    /** Varsayılan dildeki başlık; yoksa ilk bulunan dilin başlığı. */
    public static function titleOf(Post $post): string
    {
        $rows = $post->translations->sortBy(fn ($row): int => $row->locale === config('locales.default') ? 0 : 1);

        return (string) ($rows->first()?->title ?: '#'.$post->getKey());
    }

    private static function localeStatusFilter(): Filter
    {
        return Filter::make('locale_status')
            ->label(__('cms_panel.filters.locale_status'))
            ->schema([
                Select::make('locale')->label(__('cms_panel.fields.language'))->options(config('locales.supported'))->native(false),
                Select::make('status')->label(__('cms_panel.fields.status'))->options(collect(PublishStatus::cases())->mapWithKeys(fn (PublishStatus $status): array => [$status->value => $status->label()])->all())->native(false),
            ])
            ->query(fn (Builder $query, array $data): Builder => $query->when(
                filled($data['locale'] ?? null) || filled($data['status'] ?? null),
                fn (Builder $inner) => $inner->whereHas('translations', fn (Builder $rows) => $rows
                    ->when($data['locale'] ?? null, fn (Builder $r, string $locale) => $r->where('locale', $locale))
                    ->when($data['status'] ?? null, fn (Builder $r, string $status) => $r->where('status', $status))),
            ))
            ->indicateUsing(fn (array $data): array => array_filter([
                filled($data['locale'] ?? null) ? config("locales.supported.{$data['locale']}") : null,
                filled($data['status'] ?? null) ? PublishStatus::from($data['status'])->label() : null,
            ]));
    }
}
