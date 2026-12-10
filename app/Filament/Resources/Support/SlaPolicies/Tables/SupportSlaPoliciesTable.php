<?php

namespace App\Filament\Resources\Support\SlaPolicies\Tables;

use App\Models\Support\SupportSlaPolicy;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/** SLA politikası listesi. Talep bağı olan politika silinemez (talepler tarihsel vadelerini korur). */
class SupportSlaPoliciesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // `has_tickets`, silme politikasının satır başına sorgu atmaması için listede tek sorguyla hesaplanır.
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('plan')->withExists(['tickets as has_tickets' => fn (Builder $tickets) => $tickets->withoutGlobalScope(SoftDeletingScope::class)]))
            ->columns([
                TextColumn::make('name')->label(__('support_panel.fields.name'))->searchable(),
                TextColumn::make('plan.code')->label(__('support_panel.fields.plan'))->placeholder(__('support_panel.sla_policies.all_plans')),
                IconColumn::make('use_business_hours')->label(__('support_panel.sla_policies.business_hours'))->boolean(),
                TextColumn::make('warning_percent')->label(__('support_panel.sla_policies.warning_percent'))->suffix('%'),
                IconColumn::make('is_default')->label(__('support_panel.fields.default'))->boolean(),
                IconColumn::make('is_active')->label(__('support_panel.fields.active'))->boolean(),
            ])
            ->filters([TrashedFilter::make()])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton()->hidden(fn (SupportSlaPolicy $record): bool => $record->trashed() || $record->is_default),
                RestoreAction::make()->iconButton(),
            ])
            ->checkIfRecordIsSelectableUsing(fn (SupportSlaPolicy $record): bool => ! $record->is_default)
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
