<?php

namespace App\Filament\Resources\Support\Tags;

use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Support\Concerns\InSupportNavigation;
use App\Filament\Resources\Support\Tags\Pages\ManageSupportTags;
use App\Models\Support\SupportTag;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/** Talep etiketleri: serbest, küçük harfe normalize edilen anahtar sözcükler. */
class SupportTagResource extends Resource
{
    use InSupportNavigation, UsesReadableRouteKey;

    protected static ?string $model = SupportTag::class;

    protected static ?string $slug = 'support/tags';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHashtag;

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return __('support_panel.tags.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support_panel.tags.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof SupportTag ? $record->name : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('support_panel.fields.name'))->required()->maxLength(50)->unique(ignoreRecord: true),
            ColorPicker::make('color')->label(__('support_panel.tags.color'))->regex('/^#[0-9a-fA-F]{6}\z/D'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('support_panel.fields.name'))->searchable()->sortable(),
                ColorColumn::make('color')->label(__('support_panel.tags.color')),
                TextColumn::make('tickets_count')->label(__('support_panel.tags.usage'))->counts('tickets')->sortable(),
            ])
            ->defaultSort('name')
            ->recordActions([EditAction::make()->iconButton(), DeleteAction::make()->iconButton()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSupportTags::route('/')];
    }
}
