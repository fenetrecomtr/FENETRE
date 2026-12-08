<?php

namespace App\Filament\Resources\Plans;

use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Plans\Pages\CreatePlan;
use App\Filament\Resources\Plans\Pages\EditPlan;
use App\Filament\Resources\Plans\Pages\ListPlans;
use App\Filament\Resources\Plans\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Plans\RelationManagers\PricesRelationManager;
use App\Filament\Resources\Plans\Schemas\PlanForm;
use App\Filament\Resources\Plans\Tables\PlansTable;
use App\Models\Plan;
use App\Support\Search\SearchesTranslatedAttributes;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/** Katalog: Plan kayıtları ve fiyat satırları. */
class PlanResource extends Resource
{
    use SearchesTranslatedAttributes, UsesReadableRouteKey;

    protected static ?string $model = Plan::class;

    protected static int $globalSearchResultsLimit = 8;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.catalog');
    }

    public static function getModelLabel(): string
    {
        return __('catalog.plans.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('catalog.plans.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof Plan ? $record->name : null;
    }

    /** @return array<int, string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'name'];
    }

    /** @return array<string, string|null> */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        if (! $record instanceof Plan) {
            return [];
        }

        return array_filter([
            __('catalog.fields.code') => $record->code,
        ]);
    }

    /** @return array<int, Action> */
    public static function getGlobalSearchResultActions(Model $record): array
    {
        return static::canEdit($record) ? [
            Action::make('edit')
                ->label(__('shortcuts.search.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->url(static::getUrl('edit', ['record' => $record])),
        ] : [];
    }

    public static function form(Schema $schema): Schema
    {
        return PlanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlansTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            PricesRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlans::route('/'),
            'create' => CreatePlan::route('/create'),
            'edit' => EditPlan::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
