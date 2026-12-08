<?php

namespace App\Filament\Resources\Comms\Templates;

use App\Filament\Resources\Comms\Templates\Pages\EditCommsTemplate;
use App\Filament\Resources\Comms\Templates\Pages\ListCommsTemplates;
use App\Filament\Resources\Comms\Templates\RelationManagers\VersionsRelationManager;
use App\Filament\Resources\Comms\Templates\Schemas\CommsTemplateForm;
use App\Filament\Resources\Comms\Templates\Tables\CommsTemplatesTable;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Comms\CommsTemplate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * İletişim: mesaj şablonları (olay x kanal x dil). Şablonlar olay kataloğundan gelir; oluşturma ve silme yoktur.
 * Düzenleme yetkisi politikadadır (Editör yalnız ürün/pazarlama kategorisini düzenler).
 */
class CommsTemplateResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = CommsTemplate::class;

    protected static ?string $slug = 'comms/templates';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.communications');
    }

    public static function getModelLabel(): string
    {
        return __('comms_panel.templates.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('comms_panel.templates.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof CommsTemplate ? $record->event->label().' · '.$record->channel->label() : null;
    }

    /** Şablonlar katalogdan tohumlanır; elle oluşturulamaz (Sahip dahil). */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return CommsTemplateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CommsTemplatesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [VersionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCommsTemplates::route('/'),
            'edit' => EditCommsTemplate::route('/{record}/edit'),
        ];
    }
}
