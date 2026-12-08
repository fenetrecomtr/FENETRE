<?php

namespace App\Filament\Resources\Comms\Messages;

use App\Filament\Resources\Comms\Messages\Pages\ListOutboundMessages;
use App\Filament\Resources\Comms\Messages\Pages\ViewOutboundMessage;
use App\Filament\Resources\Comms\Messages\Schemas\OutboundMessageInfolist;
use App\Filament\Resources\Comms\Messages\Tables\OutboundMessagesTable;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Comms\OutboundMessage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * İletişim: gönderim günlüğü (gelen/giden e-posta ve SMS). Salt-ekleme kayıttır: oluşturma, düzenleme ve silme
 * hiçbir role (Sahip dahil) açılmaz. Alıcı adresi maskeli görünür; tam adres yalnız izinli ve parola doğrulamalı eylemle okunur.
 */
class OutboundMessageResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = OutboundMessage::class;

    protected static ?string $slug = 'comms/messages';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.communications');
    }

    public static function getModelLabel(): string
    {
        return __('comms_panel.messages.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('comms_panel.messages.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof OutboundMessage ? $record->eventEnum()?->label() ?? $record->event : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return OutboundMessageInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OutboundMessagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOutboundMessages::route('/'),
            'view' => ViewOutboundMessage::route('/{record}'),
        ];
    }
}
