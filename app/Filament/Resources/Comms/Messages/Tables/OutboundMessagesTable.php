<?php

namespace App\Filament\Resources\Comms\Messages\Tables;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationEvent;
use App\Filament\Resources\Comms\Messages\Actions\MessageActions;
use App\Filament\Resources\Comms\Support\EventLookup;
use App\Models\Comms\OutboundMessage;
use App\Services\Comms\Address;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Gönderim günlüğü listesi. Alıcı maskeli gösterilir; arama yalnız TAM adres yazılarak yapılır
 * (adres özeti `recipient_hash` ile eşleşir, kısmi arama ve adres sızıntısı yoktur).
 */
class OutboundMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label(__('comms_panel.messages.fields.created_at'))
                    ->since()
                    ->tooltip(fn (OutboundMessage $record): string => $record->created_at->toDateTimeString())
                    ->sortable(),
                TextColumn::make('channel')->label(__('comms_panel.messages.fields.channel'))
                    ->badge()
                    ->formatStateUsing(fn (MessageChannel $state): string => $state->label()),
                TextColumn::make('event')->label(__('comms_panel.messages.fields.event'))
                    ->formatStateUsing(fn (string $state): string => NotificationEvent::tryFrom($state)?->label() ?? $state)
                    ->description(fn (OutboundMessage $record): string => $record->event)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->where(fn (Builder $inner): Builder => $inner
                            ->whereIn('event', EventLookup::matching($search))
                            ->orWhereIn('recipient_hash', [Address::hash(MessageChannel::Mail, $search), Address::hash(MessageChannel::Sms, $search)]))),
                TextColumn::make('recipient')->label(__('comms_panel.messages.fields.recipient'))
                    ->state(fn (OutboundMessage $record): string => $record->maskedRecipient())
                    ->fontFamily(FontFamily::Mono),
                TextColumn::make('status')->label(__('comms_panel.messages.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (MessageStatus $state): string => $state->label())
                    ->color(fn (MessageStatus $state): string => self::statusColor($state))
                    ->sortable(),
                TextColumn::make('driver')->label(__('comms_panel.messages.fields.driver'))->placeholder('—')->toggleable(),
                TextColumn::make('attempts')->label(__('comms_panel.messages.fields.attempts'))->numeric()->toggleable(),
                IconColumn::make('is_test')->label(__('comms_panel.messages.fields.is_test'))->boolean()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('channel')->label(__('comms_panel.messages.fields.channel'))
                    ->options([
                        MessageChannel::Mail->value => MessageChannel::Mail->label(),
                        MessageChannel::Sms->value => MessageChannel::Sms->label(),
                    ]),
                SelectFilter::make('status')->label(__('comms_panel.messages.fields.status'))
                    ->options(collect(MessageStatus::cases())->mapWithKeys(fn (MessageStatus $status): array => [$status->value => $status->label()])->all()),
                SelectFilter::make('category')->label(__('comms_panel.messages.fields.category'))
                    ->options(EventLookup::categoryOptions()),
                SelectFilter::make('event')->label(__('comms_panel.messages.fields.event'))
                    ->options(EventLookup::eventOptions())
                    ->searchable(),
                Filter::make('created_between')
                    ->label(__('comms_panel.messages.filters.period'))
                    ->schema([
                        DatePicker::make('from')->label(__('comms_panel.messages.filters.from')),
                        DatePicker::make('until')->label(__('comms_panel.messages.filters.until')),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, string $from): Builder => $q->whereDate('created_at', '>=', $from))
                        ->when($data['until'] ?? null, fn (Builder $q, string $until): Builder => $q->whereDate('created_at', '<=', $until)))
                    ->indicateUsing(fn (array $data): array => array_values(array_filter([
                        filled($data['from'] ?? null) ? __('comms_panel.messages.filters.from').': '.$data['from'] : null,
                        filled($data['until'] ?? null) ? __('comms_panel.messages.filters.until').': '.$data['until'] : null,
                    ]))),
                TernaryFilter::make('is_test')->label(__('comms_panel.messages.fields.is_test')),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([MessageActions::resend(), MessageActions::revealRecipient(), MessageActions::suppress()]),
            ]);
    }

    public static function statusColor(MessageStatus $status): string
    {
        return match ($status) {
            MessageStatus::Delivered => 'success',
            MessageStatus::Sent => 'info',
            MessageStatus::Queued, MessageStatus::Sending => 'gray',
            MessageStatus::Failed, MessageStatus::Bounced, MessageStatus::Complained => 'danger',
            MessageStatus::Suppressed, MessageStatus::Cancelled => 'warning',
        };
    }
}
