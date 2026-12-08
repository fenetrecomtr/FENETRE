<?php

namespace App\Filament\Resources\Support\Mailboxes\Tables;

use App\Models\Support\SupportMailbox;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Posta kutusu listesi. Parola ve webhook anahtarı hiçbir sütunda yer almaz. */
class SupportMailboxesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('queue'))
            ->columns([
                TextColumn::make('name')->label(__('support_panel.fields.name'))->searchable(),
                TextColumn::make('address')->label(__('support_panel.mailboxes.address'))->searchable()->copyable(),
                TextColumn::make('driver')->label(__('support_panel.mailboxes.driver'))->badge(),
                TextColumn::make('queue.name')->label(__('support_panel.fields.queue')),
                IconColumn::make('is_active')->label(__('support_panel.fields.active'))->boolean(),
                TextColumn::make('last_received_at')->label(__('support_panel.mailboxes.last_received'))->since()->placeholder('—'),
                TextColumn::make('consecutive_failures')->label(__('support_panel.mailboxes.failures'))->badge()->color(fn (int $state): string => $state > 0 ? 'danger' : 'gray'),
                TextColumn::make('last_error')
                    ->label(__('support_panel.mailboxes.last_error'))
                    ->limit(60)
                    ->tooltip(fn (SupportMailbox $record): ?string => $record->last_error)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([TrashedFilter::make()])
            ->recordActions([EditAction::make()->iconButton(), DeleteAction::make()->iconButton(), RestoreAction::make()->iconButton()]);
    }
}
