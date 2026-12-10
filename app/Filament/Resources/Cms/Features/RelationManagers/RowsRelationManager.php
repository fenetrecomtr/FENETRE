<?php

namespace App\Filament\Resources\Cms\Features\RelationManagers;

use App\Enums\Cms\FeatureValueKind;
use App\Filament\Forms\Cms\LocaleTabs;
use App\Models\Cms\FeatureRow;
use App\Models\Cms\FeatureRowPlan;
use App\Models\Module;
use App\Models\Plan;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Bir özellik grubunun satırları. Modüle bağlı satırın plan hücreleri katalogdan türer (elle girilmez); bağlı
 * olmayan satırda her plan için Evet/Hayır/Metin seçilir, Metin her dilde yazılır. Hücreler `cms_feature_row_plan` pivotundadır.
 */
class RowsRelationManager extends RelationManager
{
    protected static string $relationship = 'rows';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('cms_manage.features.rows');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            LocaleTabs::make('labels', fn (string $locale): array => [
                TextInput::make("label.{$locale}")->label(__('cms_manage.features.row_label'))->maxLength(160)->required(LocaleTabs::isDefault($locale)),
                TextInput::make("hint.{$locale}")->label(__('cms_manage.features.hint'))->maxLength(240),
            ], 'label.{locale}'),
            Select::make('module_id')
                ->label(__('cms_manage.features.module'))
                ->helperText(__('cms_manage.features.module_hint'))
                ->options(fn (): array => Module::query()->orderBy('sort_order')->get()->mapWithKeys(fn (Module $module): array => [$module->getKey() => (string) $module->getTranslation('name', (string) config('locales.default'))])->all())
                ->native(false)
                ->live(),
            Toggle::make('is_active')->label(__('cms_panel.fields.is_active'))->default(true),
            Repeater::make('cells')
                ->label(__('cms_manage.features.cells'))
                ->visible(fn (Get $get): bool => blank($get('module_id')))
                ->default(fn (): array => $this->blankCells())
                ->addable(false)
                ->deletable(false)
                ->reorderable(false)
                ->schema([
                    Hidden::make('plan_id'),
                    TextInput::make('plan_name')->label(__('cms_manage.features.plan'))->disabled()->dehydrated(false),
                    Select::make('kind')
                        ->label(__('cms_manage.features.value'))
                        ->options(collect(FeatureValueKind::cases())->mapWithKeys(fn (FeatureValueKind $kind): array => [$kind->value => $kind->label()])->all())
                        ->default(FeatureValueKind::No->value)
                        ->required()
                        ->live()
                        ->native(false),
                    LocaleTabs::make('texts', fn (string $locale): array => [
                        TextInput::make("text.{$locale}")->label(__('cms_manage.features.value_text'))->maxLength(120),
                    ], 'text.{locale}')->visible(fn (Get $get): bool => $get('kind') === FeatureValueKind::Text->value),
                ])
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('module'))
            ->columns([
                TextColumn::make('label')
                    ->label(__('cms_manage.features.row_label'))
                    ->state(fn (FeatureRow $record): string => (string) $record->getTranslation('label', (string) config('locales.default'))),
                TextColumn::make('module')->label(__('cms_manage.features.module'))->state(fn (FeatureRow $record): ?string => $record->module?->getTranslation('name', (string) config('locales.default')))->placeholder('-'),
                IconColumn::make('is_active')->label(__('cms_panel.fields.is_active'))->boolean(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->headerActions([
                CreateAction::make()->using(function (array $data): Model {
                    $cells = (array) Arr::pull($data, 'cells', []);

                    return DB::transaction(function () use ($data, $cells): Model {
                        $row = $this->getRelationship()->create([...$data, 'sort_order' => (int) $this->getRelationship()->max('sort_order') + 1]);
                        $this->syncCells($row, $cells);

                        return $row;
                    });
                }),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, FeatureRow $record): array => [
                        ...$data,
                        'label' => $record->getTranslations('label'),
                        'hint' => $record->getTranslations('hint'),
                        'cells' => $this->cellsFor($record),
                    ])
                    ->using(function (Model $record, array $data): Model {
                        $cells = (array) Arr::pull($data, 'cells', []);

                        return DB::transaction(function () use ($record, $data, $cells): Model {
                            $record->update($data);
                            $this->syncCells($record, $cells);

                            return $record;
                        });
                    }),
                DeleteAction::make(),
            ]);
    }

    /** @return list<array{plan_id: int, plan_name: string, kind: string, text: array<string, string>}> */
    private function blankCells(): array
    {
        return array_values(Plan::query()->orderBy('sort_order')->get()
            ->map(fn (Plan $plan): array => ['plan_id' => $plan->id, 'plan_name' => (string) $plan->getTranslation('name', (string) config('locales.default')), 'kind' => FeatureValueKind::No->value, 'text' => []])
            ->all());
    }

    /**
     * Kayıtlı hücreleri formun beklediği biçime getirir; sonradan eklenen planlar boş hücreyle tamamlanır.
     *
     * @return list<array{plan_id: int, plan_name: string, kind: string, text: array<string, string>}>
     */
    private function cellsFor(FeatureRow $row): array
    {
        $stored = $row->plans->keyBy('id');

        return array_map(function (array $cell) use ($stored): array {
            $pivot = $stored->get($cell['plan_id'])?->getRelation('pivot');

            return ! $pivot instanceof FeatureRowPlan ? $cell : [
                ...$cell,
                'kind' => $pivot->value_kind->value,
                'text' => (array) $pivot->value_text,
            ];
        }, $this->blankCells());
    }

    /**
     * Hücreleri pivota yazar. Modüle bağlı satırda hücre tutulmaz (değer katalogdan türer). Metin değeri JSON olarak
     * saklanır; `sync` ham pivot yazdığından model dönüştürücüsü devreye girmez.
     *
     * @param  array<array-key, array<string, mixed>>  $cells
     */
    private function syncCells(Model $row, array $cells): void
    {
        if (! $row instanceof FeatureRow) {
            return;
        }

        if ($row->module_id !== null) {
            $row->plans()->detach();

            return;
        }

        $sync = [];

        foreach ($cells as $cell) {
            $kind = FeatureValueKind::tryFrom((string) ($cell['kind'] ?? '')) ?? FeatureValueKind::No;
            $text = $kind === FeatureValueKind::Text ? array_filter(array_map(fn (mixed $value): string => trim((string) $value), (array) ($cell['text'] ?? [])), fn (string $value): bool => $value !== '') : [];

            $sync[(int) $cell['plan_id']] = ['value_kind' => $kind->value, 'value_text' => $text === [] ? null : json_encode($text, JSON_UNESCAPED_UNICODE)];
        }

        $row->plans()->sync($sync);
    }
}
