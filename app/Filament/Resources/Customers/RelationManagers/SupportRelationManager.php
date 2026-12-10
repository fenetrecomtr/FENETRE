<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Auth\Permission;
use App\Filament\Resources\Support\Tickets\SlaPresenter;
use App\Filament\Resources\Support\Tickets\TicketResource;
use App\Filament\Support\PanelUser;
use App\Models\Customer;
use App\Models\Support\Ticket;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Müşteri kaydının "Destek" sekmesi: müşterinin talepleri (salt okunur; talep ekranına bağlantı verir). */
class SupportRelationManager extends RelationManager
{
    protected static string $relationship = 'tickets';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('support_panel.customer_tab.title');
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        /** @var Customer $ownerRecord */
        $open = $ownerRecord->tickets()->open()->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return PanelUser::find()?->hasPermission(Permission::TicketsView) ?? false;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('assignee'))
            ->recordTitleAttribute('ticket_no')
            ->columns([
                TextColumn::make('ticket_no')->label(__('support_panel.fields.ticket_no'))->fontFamily(FontFamily::Mono)->searchable()->sortable(),
                TextColumn::make('subject')->label(__('support_panel.fields.subject'))->limit(60)->searchable(),
                TextColumn::make('status')->label(__('support_panel.fields.status'))->badge(),
                TextColumn::make('priority')->label(__('support_panel.fields.priority'))->badge(),
                TextColumn::make('assignee.name')->label(__('support_panel.fields.assignee'))->placeholder(__('support_panel.fields.unassigned')),
                TextColumn::make('sla')
                    ->label(__('support_panel.fields.sla'))
                    ->state(fn (Ticket $record): ?string => SlaPresenter::summary($record)['label'] ?? null)
                    ->color(fn (Ticket $record): string => SlaPresenter::summary($record)['color'] ?? 'gray')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('last_activity_at')->label(__('support_panel.fields.last_activity'))->since()->sortable(),
            ])
            ->defaultSort('last_activity_at', 'desc')
            ->recordUrl(fn (Ticket $record): string => TicketResource::getUrl('view', ['record' => $record]))
            ->recordActions([ViewAction::make()->iconButton()->url(fn (Ticket $record): string => TicketResource::getUrl('view', ['record' => $record]))]);
    }
}
