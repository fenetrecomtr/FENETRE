<?php

namespace App\Filament\Resources\Support\Queues\Tables;

use App\Enums\Support\TicketStatus;
use App\Models\Support\SupportQueue;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Kuyruk listesi: kuyruğun yükü (açık talep) ve üye sayısı tek sorguda sayılır. */
class SupportQueuesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['slaPolicy', 'manager'])
                ->withCount(['members', 'tickets as open_tickets_count' => fn (Builder $tickets): Builder => $tickets->whereIn('status', TicketStatus::openValues())]))
            ->columns([
                TextColumn::make('name')->label(__('support_panel.fields.name'))->searchable(),
                TextColumn::make('slug')->label(__('support_panel.fields.slug'))->fontFamily(FontFamily::Mono)->toggleable(),
                TextColumn::make('assignment_strategy')->label(__('support_panel.queues.strategy'))->badge(),
                TextColumn::make('slaPolicy.name')->label(__('support_panel.fields.sla_policy'))->placeholder(__('support_panel.queues.default_policy')),
                TextColumn::make('manager.name')->label(__('support_panel.queues.manager'))->placeholder('—')->toggleable(),
                TextColumn::make('members_count')->label(__('support_panel.queues.members'))->numeric()->sortable(),
                TextColumn::make('open_tickets_count')
                    ->label(__('support_panel.queues.open_tickets'))
                    ->numeric()
                    ->sortable()
                    ->description(fn (SupportQueue $record): string => $record->members_count > 0
                        ? __('support_panel.queues.load', ['count' => number_format((int) $record->getAttribute('open_tickets_count') / $record->members_count, 1)])
                        : ''),
                IconColumn::make('is_active')->label(__('support_panel.fields.active'))->boolean(),
                IconColumn::make('is_default')->label(__('support_panel.fields.default'))->boolean()->toggleable(),
            ])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->filters([TrashedFilter::make()])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
                RestoreAction::make()->iconButton(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make(), RestoreBulkAction::make()])]);
    }
}
