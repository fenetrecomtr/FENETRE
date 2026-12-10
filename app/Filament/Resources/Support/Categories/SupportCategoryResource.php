<?php

namespace App\Filament\Resources\Support\Categories;

use App\Enums\Support\TicketPriority;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Support\Categories\Pages\ManageSupportCategories;
use App\Filament\Resources\Support\Concerns\InSupportNavigation;
use App\Filament\Resources\Support\Concerns\TranslatedRecordData;
use App\Filament\Support\TranslatableForm;
use App\Models\Support\SupportCategory;
use App\Models\Support\SupportQueue;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/** Talep kategorileri: en çok iki seviyeli ağaç; her kategori varsayılan kuyruk ve öncelik önerir. */
class SupportCategoryResource extends Resource
{
    use InSupportNavigation, UsesReadableRouteKey;

    protected static ?string $model = SupportCategory::class;

    protected static ?string $slug = 'support/categories';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('support_panel.categories.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support_panel.categories.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof SupportCategory ? $record->name : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TranslatableForm::tabs(['name' => 'text'], ['name' => __('support_panel.fields.name')]),
            TextInput::make('slug')
                ->label(__('support_panel.fields.slug'))
                ->required()
                ->maxLength(80)
                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                ->unique(ignoreRecord: true),
            Select::make('parent_id')
                ->label(__('support_panel.categories.parent'))
                ->options(fn (?SupportCategory $record): array => SupportCategory::query()
                    ->whereNull('parent_id')
                    ->when($record, fn (Builder $query) => $query->whereKeyNot($record->getKey()))
                    ->orderBy('sort')->get()->mapWithKeys(fn ($model): array => [$model->getKey() => $model->name])->all())
                ->disabled(fn (?SupportCategory $record): bool => $record?->children()->exists() ?? false)
                ->placeholder(__('support_panel.categories.root')),
            Select::make('default_queue_id')
                ->label(__('support_panel.categories.default_queue'))
                ->options(fn (): array => SupportQueue::query()->where('is_active', true)->orderBy('sort')->get()->mapWithKeys(fn ($model): array => [$model->getKey() => $model->name])->all())
                ->placeholder('—'),
            Select::make('default_priority')->label(__('support_panel.categories.default_priority'))->options(TicketPriority::class)->placeholder('—'),
            TextInput::make('sort')->label(__('support_panel.fields.sort'))->numeric()->integer()->minValue(0)->maxValue(65535)->default(0),
            Toggle::make('is_active')->label(__('support_panel.fields.active'))->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['parent', 'defaultQueue']))
            ->columns([
                TextColumn::make('name')->label(__('support_panel.fields.name'))->searchable(),
                TextColumn::make('parent.name')->label(__('support_panel.categories.parent'))->placeholder('—'),
                TextColumn::make('slug')->label(__('support_panel.fields.slug'))->fontFamily(FontFamily::Mono)->toggleable(),
                TextColumn::make('defaultQueue.name')->label(__('support_panel.categories.default_queue'))->placeholder('—'),
                TextColumn::make('default_priority')->label(__('support_panel.categories.default_priority'))->badge()->placeholder('—'),
                IconColumn::make('is_active')->label(__('support_panel.fields.active'))->boolean(),
            ])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->filters([TrashedFilter::make()])
            ->recordActions([
                EditAction::make()->iconButton()->mutateRecordDataUsing(fn (array $data, Model $record): array => TranslatedRecordData::fill($record, $data)),
                DeleteAction::make()->iconButton(),
                RestoreAction::make()->iconButton(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSupportCategories::route('/')];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
