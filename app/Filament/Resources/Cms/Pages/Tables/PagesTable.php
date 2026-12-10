<?php

namespace App\Filament\Resources\Cms\Pages\Tables;

use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Page;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Lang;

/** Sayfa listesi: başlık (varsayılan dil), tür, dil başına durum rozetleri, üst sayfa ve güncelleme zamanı. */
class PagesTable
{
    /** @param  bool  $services  Hizmetler ekranı: tür sütunu ve süzgeci gösterilmez (hepsi hizmettir). */
    public static function configure(Table $table, bool $services = false): Table
    {
        return $table
            // Liste blokları (büyük JSON) okumaz: yalnızca rozetler ve başlık için gereken sütunlar.
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'translations' => fn ($rows) => $rows->select(['id', 'page_id', 'locale', 'title', 'slug', 'status', 'published_at', 'scheduled_at']),
                'parent.translations' => fn ($rows) => $rows->select(['id', 'page_id', 'locale', 'title']),
            ]))
            ->columns([
                TextColumn::make('title')
                    ->label(__('cms_panel.fields.title'))
                    ->state(fn (Page $record): string => self::titleOf($record))
                    ->description(fn (Page $record): ?string => $record->is_system ? Lang::string('cms_panel.pages.system') : null)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(fn (Builder $inner) => $inner
                        ->whereHas('translations', fn (Builder $rows) => $rows->where('title', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%"))
                        ->orWhere('key', 'like', "%{$search}%"))),
                TextColumn::make('kind')->label(__('cms_panel.fields.kind'))->badge()->formatStateUsing(fn (PageKind $state): string => $state->label())->visible(! $services),
                ViewColumn::make('statuses')
                    ->label(__('cms_panel.fields.status'))
                    ->view('filament.cms.status-badges')
                    ->viewData(fn (Page $record): array => ['translations' => $record->translations]),
                TextColumn::make('parent')
                    ->label(__('cms_panel.fields.parent'))
                    ->state(fn (Page $record): ?string => $record->parent === null ? null : self::titleOf($record->parent))
                    ->placeholder('-'),
                TextColumn::make('updated_at')->label(__('cms_panel.fields.updated_at'))->dateTime()->sortable()->toggleable(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([
                ...($services ? [] : [
                    SelectFilter::make('kind')->label(__('cms_panel.fields.kind'))->options(fn (): array => collect(PageKind::cases())->reject(fn (PageKind $kind): bool => $kind === PageKind::Service)->mapWithKeys(fn (PageKind $kind): array => [$kind->value => $kind->label()])->all()),
                ]),
                self::localeStatusFilter(),
                Filter::make('missing_translation')
                    ->label(__('cms_panel.filters.missing_translation'))
                    ->query(fn (Builder $query): Builder => $query->has('translations', '<', count(config('locales.supported')))),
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

    /** Varsayılan dildeki başlık; yoksa sistem anahtarı ya da herhangi bir dilin başlığı. */
    public static function titleOf(Page $page): string
    {
        $rows = $page->translations->sortBy(fn ($row): int => $row->locale === config('locales.default') ? 0 : 1);

        return (string) ($rows->first()?->title ?: $page->key ?: '#'.$page->getKey());
    }

    /**
     * Üst sayfa seçenekleri: kendisi ve çocukları hariç, kendi alt ağacıyla birlikte hiyerarşi sınırını aşmayacak sayfalar.
     * Hizmetler ile genel sayfalar birbirinin altına girmez: `$services` seçeneklerin türünü belirler.
     *
     * @return array<int, string>
     */
    public static function parentOptions(?Page $record, bool $services = false): array
    {
        $excluded = $record === null ? [] : [$record->getKey(), ...$record->children->pluck('id')->all()];
        $maxDepth = (int) config('site.max_page_depth');

        // Taşınan sayfanın kendi alt ağacı da yeni konumda sınırı aşmamalı (`Page::guardHierarchy` ile aynı kural).
        $maxParentDepth = $maxDepth - 1 - ($record?->exists ? $record->subtreeHeight($maxDepth) : 0);

        return Page::query()
            ->with(['translations:id,page_id,locale,title', 'parent.parent'])
            ->where('kind', $services ? '=' : '!=', PageKind::Service->value)
            ->whereNotIn('id', $excluded)
            ->get()
            ->filter(fn (Page $page): bool => $page->depth() <= $maxParentDepth)
            ->mapWithKeys(fn (Page $page): array => [$page->getKey() => self::titleOf($page)])
            ->sort()
            ->all();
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
