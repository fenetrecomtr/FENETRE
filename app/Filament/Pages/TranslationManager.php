<?php

namespace App\Filament\Pages;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Filament\Support\PanelUser;
use App\Support\Lang\Locales;
use App\Support\Lang\TranslationCatalog;
use App\Support\Lang\TranslationEditor;
use App\Support\Security\SecurityLog;
use App\Support\Security\SudoMode;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Dil dosyalarındaki çevirileri tüm diller yan yana gösterir ve panelden düzenletir.
 * Düzenlenen değerler veritabanında (translation_overrides) saklanır; dil dosyaları değişmez.
 */
class TranslationManager extends Page implements HasTable
{
    use AuthorizesByPermission, InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static ?int $navigationSort = 93;

    protected string $view = 'filament.pages.translation-manager';

    protected static function requiredPermission(): Permission
    {
        return Permission::TranslationsView;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.system');
    }

    public static function getNavigationLabel(): string
    {
        return __('translations.title');
    }

    public function getTitle(): string|Htmlable
    {
        return __('translations.heading');
    }

    /**
     * Dil başına eksik çeviri sayısı; sayfa başlığındaki rozetleri besler.
     *
     * @return array<string, int>
     */
    public function getMissingCounts(): array
    {
        return app(TranslationCatalog::class)->missingCounts();
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (?string $search, array $filters, ?string $sortColumn, ?string $sortDirection, int|string $page, int|string $recordsPerPage): LengthAwarePaginator => $this->records($search, $filters, $sortColumn, $sortDirection, (int) $page, (int) $recordsPerPage))
            ->columns($this->columns())
            ->filters($this->filters())
            ->deferFilters(false)
            ->recordActions([
                $this->editAction(),
                $this->revertAction(),
            ])
            ->headerActions([$this->exportAction()])
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->searchPlaceholder(__('translations.columns.key'));
    }

    /**
     * Arama, filtre ve sıralamayı uygulayıp sayfalanmış satırları döndürür.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function records(?string $search, array $filters, ?string $sortColumn, ?string $sortDirection, int $page, int $recordsPerPage): LengthAwarePaginator
    {
        $rows = app(TranslationCatalog::class)->rows();

        $rows = $this->applySearch($rows, $search);
        $rows = $this->applyFilters($rows, $filters);

        if ($sortColumn !== null && $rows->isNotEmpty() && array_key_exists($sortColumn, $rows->first())) {
            $rows = $rows->sortBy($sortColumn, SORT_NATURAL | SORT_FLAG_CASE, $sortDirection === 'desc')->values();
        }

        return new LengthAwarePaginator(
            $rows->forPage($page, $recordsPerPage)->keyBy('id'),
            $rows->count(),
            $recordsPerPage,
            $page,
        );
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    private function applySearch(Collection $rows, ?string $search): Collection
    {
        $needle = mb_strtolower(trim((string) $search));

        if ($needle === '') {
            return $rows;
        }

        return $rows->filter(function (array $row) use ($needle): bool {
            $haystack = [$row['full']];

            foreach (Locales::codes() as $locale) {
                $haystack[] = $row["value_{$locale}"];
            }

            return str_contains(mb_strtolower(implode("\n", $haystack)), $needle);
        })->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function applyFilters(Collection $rows, array $filters): Collection
    {
        $group = $filters['group']['value'] ?? null;
        $missing = $filters['missing_locale']['value'] ?? null;

        if (filled($group)) {
            $rows = $rows->where('group', $group);
        }

        if ($missing === 'any') {
            $rows = $rows->filter(fn (array $row): bool => collect(Locales::translated())->contains(fn (string $locale): bool => $row["missing_{$locale}"]));
        } elseif (filled($missing) && Locales::isSupported($missing)) {
            $rows = $rows->where("missing_{$missing}", true);
        }

        if (! empty($filters['overridden']['isActive'])) {
            $rows = $rows->filter(fn (array $row): bool => collect(Locales::codes())->contains(fn (string $locale): bool => $row["overridden_{$locale}"]));
        }

        return $rows->values();
    }

    /** @return list<TextColumn> */
    private function columns(): array
    {
        $columns = [
            TextColumn::make('group')
                ->label(__('translations.columns.group'))
                ->badge()
                ->color('gray')
                ->sortable(),
            TextColumn::make('key')
                ->label(__('translations.columns.key'))
                ->fontFamily('mono')
                ->searchable()
                ->sortable(),
        ];

        foreach (Locales::codes() as $locale) {
            $columns[] = TextColumn::make("value_{$locale}")
                ->label(Locales::markedName($locale))
                ->state(fn (array $record): string => $record["missing_{$locale}"] ? __('translations.status.missing') : $record["value_{$locale}"])
                ->color(fn (array $record): ?string => match (true) {
                    $record["missing_{$locale}"] => 'danger',
                    $record["overridden_{$locale}"] => 'warning',
                    default => null,
                })
                ->limit(70)
                ->tooltip(fn (array $record): ?string => $record["missing_{$locale}"] ? null : $record["value_{$locale}"])
                ->sortable();
        }

        return $columns;
    }

    /** @return list<SelectFilter|Filter> */
    private function filters(): array
    {
        $groups = app(TranslationCatalog::class)->rows()->pluck('group')->unique()->sort()->values();

        return [
            SelectFilter::make('group')
                ->label(__('translations.filters.group'))
                ->options($groups->mapWithKeys(fn (string $group): array => [$group => $group])->all()),
            SelectFilter::make('missing_locale')
                ->label(__('translations.filters.missing_locale'))
                ->options(['any' => __('translations.filters.any_missing')] + collect(Locales::translated())->mapWithKeys(fn (string $locale): array => [$locale => Locales::name($locale)])->all()),
            Filter::make('overridden')
                ->label(__('translations.filters.overridden'))
                ->toggle(),
        ];
    }

    private function editAction(): Action
    {
        return Action::make('edit')
            ->label(__('translations.actions.edit'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->modalHeading(__('translations.actions.edit_heading'))
            ->authorize(Permission::TranslationsManage)
            ->visible(fn (array $record): bool => app(TranslationEditor::class)->canManage($record['group']))
            ->modalWidth('3xl')
            ->fillForm(fn (array $record): array => collect(Locales::codes())
                ->mapWithKeys(fn (string $locale): array => ["value_{$locale}" => $record["value_{$locale}"]])
                ->all())
            ->schema(fn (array $record): array => [...$this->sudoFields($record['group']), ...collect(Locales::codes())
                ->map(fn (string $locale): Textarea => Textarea::make("value_{$locale}")
                    ->label(Locales::name($locale))
                    ->rows(2)
                    ->maxLength(TranslationEditor::MAX_LENGTH)
                    ->helperText($record["file_{$locale}"] === '' ? null : Lang::string('translations.form.file_value', ['value' => $record["file_{$locale}"]]))
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        $error = is_string($value) && trim($value) !== ''
                            ? app(TranslationEditor::class)->validationError($record['group'], $record['key'], trim($value))
                            : null;

                        if ($error !== null) {
                            $fail($error);
                        }
                    }))
                ->all()])
            ->action(function (array $data, array $record): void {
                Gate::authorize(Permission::TranslationsManage->value);

                if (! $this->confirmCritical($record['group'], $data)) {
                    return;
                }

                $values = collect(Locales::codes())
                    ->mapWithKeys(fn (string $locale): array => [$locale => $data["value_{$locale}"] ?? null])
                    ->all();

                app(TranslationEditor::class)->save($record['group'], $record['key'], $values, PanelUser::id());
                $this->flushCachedTableRecords();

                Notification::make()->title(__('translations.notifications.saved'))->success()->send();
            });
    }

    private function revertAction(): Action
    {
        return Action::make('revert')
            ->label(__('translations.actions.revert'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->authorize(Permission::TranslationsManage)
            ->visible(fn (array $record): bool => app(TranslationEditor::class)->canManage($record['group'])
                && collect(Locales::codes())->contains(fn (string $locale): bool => $record["overridden_{$locale}"]))
            ->requiresConfirmation()
            ->modalHeading(__('translations.actions.revert_heading'))
            ->modalDescription(__('translations.actions.revert_description'))
            ->schema(fn (array $record): array => $this->sudoFields($record['group']))
            ->action(function (array $data, array $record): void {
                Gate::authorize(Permission::TranslationsManage->value);

                if (! $this->confirmCritical($record['group'], $data)) {
                    return;
                }

                app(TranslationEditor::class)->revert($record['group'], $record['key']);
                $this->flushCachedTableRecords();

                Notification::make()->title(__('translations.notifications.reverted'))->success()->send();
            });
    }

    private function exportAction(): Action
    {
        return Action::make('export')
            ->label(__('translations.actions.export'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->authorize(Permission::TranslationsManage)
            ->schema([
                Select::make('scope')
                    ->label(__('translations.actions.export_scope'))
                    ->options([
                        'overrides' => __('translations.actions.export_overrides'),
                        'all' => __('translations.actions.export_all'),
                    ])
                    ->default('overrides')
                    ->required()
                    ->native(false),
            ])
            ->action(function (array $data): StreamedResponse {
                Gate::authorize(Permission::TranslationsManage->value);

                $export = app(TranslationEditor::class)->export($data['scope'] === 'overrides', app(TranslationCatalog::class));

                SecurityLog::security('translations_exported', null, [
                    'scope' => $data['scope'] === 'overrides' ? 'overrides' : 'all',
                    'rows' => array_sum(array_map('count', $export)),
                ]);

                return response()->streamDownload(
                    fn () => print json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'translations.json',
                    ['Content-Type' => 'application/json'],
                );
            });
    }

    /**
     * Kritik grup çevirisi değiştirilirken parola alanı (sudo penceresi açıksa boş).
     *
     * @return list<TextInput>
     */
    private function sudoFields(string $group): array
    {
        return app(TranslationEditor::class)->isCritical($group) ? SudoMode::fields() : [];
    }

    /**
     * Kritik grupta işlem öncesi parola doğrulaması; doğrulanamazsa işlem durdurulur.
     *
     * @param  array<string, mixed>  $data
     */
    private function confirmCritical(string $group, array $data): bool
    {
        return ! app(TranslationEditor::class)->isCritical($group) || SudoMode::verify($data);
    }
}
