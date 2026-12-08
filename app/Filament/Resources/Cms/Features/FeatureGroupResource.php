<?php

namespace App\Filament\Resources\Cms\Features;

use App\Filament\Forms\Cms\LocaleTabs;
use App\Filament\Resources\Cms\CmsResource;
use App\Filament\Resources\Cms\Features\Pages\CreateFeatureGroup;
use App\Filament\Resources\Cms\Features\Pages\EditFeatureGroup;
use App\Filament\Resources\Cms\Features\Pages\ListFeatureGroups;
use App\Filament\Resources\Cms\Features\RelationManagers\RowsRelationManager;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Cms\FeatureGroup;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Plan karşılaştırma tablosunun özellik grupları ("Satış ve Stok" gibi). Grubun satırları alt kayıttır; bir modüle
 * bağlı satırın hücreleri katalogdaki plan-modül ilişkisinden türer, bağlı olmayanlar elle Evet/Hayır/Metin girilir.
 */
class FeatureGroupResource extends CmsResource
{
    use UsesReadableRouteKey;

    protected static ?string $model = FeatureGroup::class;

    protected static string $labelFile = 'cms_manage';

    protected static string $labelGroup = 'features';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?int $navigationSort = 75;

    protected static function recordTitle(Model $record): string
    {
        return $record instanceof FeatureGroup ? (string) $record->getTranslation('name', (string) config('locales.default')) : '';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('sort_order')->label(__('cms_panel.fields.sort_order'))->numeric()->integer()->minValue(0)->default(0),
            Toggle::make('is_active')->label(__('cms_panel.fields.is_active'))->default(true),
            LocaleTabs::make('names', fn (string $locale): array => [
                TextInput::make("name.{$locale}")
                    ->label(__('cms_panel.fields.name'))
                    ->maxLength(120)
                    ->required(LocaleTabs::isDefault($locale)),
            ], 'name.{locale}'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('cms_panel.fields.name'))
                    ->state(fn (FeatureGroup $record): string => self::recordTitle($record))
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where('name', 'like', "%{$search}%")),
                TextColumn::make('rows_count')->label(__('cms_manage.features.rows'))->counts('rows'),
                IconColumn::make('is_active')->label(__('cms_panel.fields.is_active'))->boolean(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getRelations(): array
    {
        return [RowsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFeatureGroups::route('/'),
            'create' => CreateFeatureGroup::route('/create'),
            'edit' => EditFeatureGroup::route('/{record}/edit'),
        ];
    }
}
