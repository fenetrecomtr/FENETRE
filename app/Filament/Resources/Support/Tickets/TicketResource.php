<?php

namespace App\Filament\Resources\Support\Tickets;

use App\Enums\Support\TicketStatus;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Support\Tickets\Pages\ListTickets;
use App\Filament\Resources\Support\Tickets\Pages\ViewTicket;
use App\Filament\Resources\Support\Tickets\Schemas\TicketInfolist;
use App\Filament\Resources\Support\Tickets\Tables\TicketsTable;
use App\Models\Support\Ticket;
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

/**
 * Destek talepleri: kuyruk görünümleri, talep ekranı ve toplu işlemler. Yetki `SupportTicketPolicy` ile
 * (`tickets.*`); durum değişiklikleri yalnız `TicketService` üzerinden yapılır.
 */
class TicketResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = Ticket::class;

    protected static ?string $slug = 'support/tickets';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLifebuoy;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'ticket_no';

    protected static int $globalSearchResultsLimit = 8;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.support');
    }

    public static function getModelLabel(): string
    {
        return __('support_panel.tickets.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support_panel.tickets.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof Ticket ? $record->ticket_no : null;
    }

    /** Menü rozeti: atanmamış, yeni ve spam olmayan talepler. */
    public static function getNavigationBadge(): ?string
    {
        $count = Ticket::query()->notSpam()->unassigned()->where('status', TicketStatus::New->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    /** @return array<int, string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['ticket_no', 'subject', 'requester_email', 'requester_name'];
    }

    /** @return array<string, string|null> */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        if (! $record instanceof Ticket) {
            return [];
        }

        return array_filter([
            __('support_panel.fields.status') => $record->status->getLabel(),
            __('support_panel.fields.requester') => $record->requester_name,
        ]);
    }

    /** @return array<int, Action> */
    public static function getGlobalSearchResultActions(Model $record): array
    {
        return [
            Action::make('view')
                ->label(__('support_panel.actions.open'))
                ->icon(Heroicon::OutlinedEye)
                ->url(static::getUrl('view', ['record' => $record])),
        ];
    }

    /** Talepler oluşturma sihirbazı modal eylemiyle yapılır; kayıt formu yoktur. */
    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function infolist(Schema $schema): Schema
    {
        return TicketInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TicketsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTickets::route('/'),
            'view' => ViewTicket::route('/{record}'),
        ];
    }

    /** Çöpteki talepler de açılabilir (geri alma için). */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
