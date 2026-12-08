<?php

namespace App\Filament\Resources\Cms\Menus;

use App\Filament\Resources\Cms\CmsResource;
use App\Filament\Resources\Cms\Menus\Pages\EditMenu;
use App\Filament\Resources\Cms\Menus\Pages\ListMenus;
use App\Filament\Resources\Cms\Menus\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Cms\Menu;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Site menüleri: konumlar (üst bar, alt bilgi sütunları, mobil ek menü) tohumlanır; panelden yalnız ad ve öğeler
 * düzenlenir. Menü konumu boş bırakılırsa genel site yerleşik varsayılan bağlantıları gösterir.
 */
class MenuResource extends CmsResource
{
    use UsesReadableRouteKey;

    protected static ?string $model = Menu::class;

    protected static string $labelFile = 'cms_manage';

    protected static string $labelGroup = 'menus';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static ?int $navigationSort = 70;

    protected static function recordTitle(Model $record): string
    {
        return $record instanceof Menu ? (string) $record->name : '';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('cms_panel.fields.name'))->required()->maxLength(120),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('cms_panel.fields.name'))->searchable(),
                TextColumn::make('key')->label(__('cms_manage.menus.location'))->badge()->formatStateUsing(fn ($state): string => $state->label()),
                TextColumn::make('items_count')->label(__('cms_manage.menus.items'))->counts('items'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [ItemsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMenus::route('/'),
            'edit' => EditMenu::route('/{record}/edit'),
        ];
    }
}
