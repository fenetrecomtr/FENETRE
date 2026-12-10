<?php

namespace App\Filament\Resources\Support\Tickets\Tables;

use App\Filament\Resources\Support\Tickets\Actions\TicketBulkActions;
use App\Filament\Resources\Support\Tickets\Filters\TicketFilters;
use App\Filament\Resources\Support\Tickets\SlaPresenter;
use App\Filament\Resources\Support\Tickets\TicketResource;
use App\Models\Support\Ticket;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Talep listesi: kuyruk çalışma ekranı. İlişkiler tek seferde yüklenir (satır başına sorgu yok). */
class TicketsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['queue', 'assignee', 'customer', 'tags']))
            ->columns([
                TextColumn::make('ticket_no')
                    ->label(__('support_panel.fields.ticket_no'))
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('subject')
                    ->label(__('support_panel.fields.subject'))
                    ->limit(70)
                    ->tooltip(fn (Ticket $record): string => $record->subject)
                    ->searchable(),
                TextColumn::make('status')->label(__('support_panel.fields.status'))->badge()->sortable(),
                TextColumn::make('priority')
                    ->label(__('support_panel.fields.priority'))
                    ->badge()
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderByRaw(
                        "case priority when 'urgent' then 4 when 'high' then 3 when 'normal' then 2 else 1 end ".($direction === 'desc' ? 'desc' : 'asc'),
                    )),
                TextColumn::make('requester_name')
                    ->label(__('support_panel.fields.requester'))
                    ->description(fn (Ticket $record): string => $record->requester_email)
                    ->searchable(['requester_name', 'requester_email']),
                TextColumn::make('customer.name')->label(__('support_panel.fields.customer'))->placeholder('—')->toggleable(),
                TextColumn::make('queue.name')->label(__('support_panel.fields.queue'))->toggleable(),
                TextColumn::make('assignee.name')->label(__('support_panel.fields.assignee'))->placeholder(__('support_panel.fields.unassigned')),
                IconColumn::make('channel')
                    ->label(__('support_panel.fields.channel'))
                    ->icon(fn (Ticket $record): Heroicon => match ($record->channel->value) {
                        'email' => Heroicon::OutlinedEnvelope,
                        'phone' => Heroicon::OutlinedPhone,
                        'whatsapp' => Heroicon::OutlinedChatBubbleLeftRight,
                        'erp' => Heroicon::OutlinedServerStack,
                        'panel' => Heroicon::OutlinedComputerDesktop,
                        default => Heroicon::OutlinedGlobeAlt,
                    })
                    ->tooltip(fn (Ticket $record): string => $record->channel->getLabel())
                    ->toggleable(),
                TextColumn::make('sla')
                    ->label(__('support_panel.fields.sla'))
                    ->state(fn (Ticket $record): ?string => SlaPresenter::summary($record)['label'] ?? null)
                    ->color(fn (Ticket $record): string => SlaPresenter::summary($record)['color'] ?? 'gray')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('tags.name')->label(__('support_panel.fields.tags'))->badge()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_activity_at')->label(__('support_panel.fields.last_activity'))->since()->sortable(),
                TextColumn::make('created_at')->label(__('support_panel.fields.created_at'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('last_activity_at', 'desc')
            ->filters(TicketFilters::make(), layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['default' => 1, 'md' => 2, 'xl' => 4])
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->poll('30s')
            ->recordUrl(fn (Ticket $record): string => self::viewUrl($record))
            ->recordActions([ViewAction::make()->iconButton()->url(fn (Ticket $record): string => self::viewUrl($record))])
            ->toolbarActions(TicketBulkActions::make())
            // Sınır, kayıtlar belleğe yüklenmeden seçim aşamasında uygulanır (`each` denetimi ikinci güvence).
            ->maxSelectableRecords(TicketBulkActions::LIMIT);
    }

    private static function viewUrl(Ticket $record): string
    {
        return TicketResource::getUrl('view', ['record' => $record]);
    }
}
