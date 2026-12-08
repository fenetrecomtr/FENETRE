<?php

namespace App\Filament\Resources\Modules;

use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Modules\Pages\CreateModule;
use App\Filament\Resources\Modules\Pages\EditModule;
use App\Filament\Resources\Modules\Pages\ListModules;
use App\Filament\Resources\Modules\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Modules\RelationManagers\PricesRelationManager;
use App\Filament\Resources\Modules\Schemas\ModuleForm;
use App\Filament\Resources\Modules\Tables\ModulesTable;
use App\Models\Module;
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

/** Katalog: Module kayıtları ve fiyat satırları. */
class ModuleResource extends Resource
{
    use SearchesTranslatedAttributes, UsesReadableRouteKey;

    protected static ?string $model = Module::class;

    protected static int $globalSearchResultsLimit = 8;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static ?int $navigationSort = 30;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.catalog');
    }

    public static function getModelLabel(): string
    {
        return __('catalog.modules.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('catalog.modules.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof Module ? $record->name : null;
    }

    /** @return array<int, string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['key', 'name'];
    }

    /** @return array<string, string|null> */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        if (! $record instanceof Module) {
            return [];
        }

        return array_filter([
            __('catalog.fields.key') => $record->key,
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
        return ModuleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ModulesTable::configure($table);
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
            'index' => ListModules::route('/'),
            'create' => CreateModule::route('/create'),
            'edit' => EditModule::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
