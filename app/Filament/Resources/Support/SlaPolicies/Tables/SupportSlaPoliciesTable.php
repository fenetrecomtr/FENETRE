<?php

namespace App\Filament\Resources\Support\SlaPolicies\Tables;

use App\Models\Support\SupportSlaPolicy;
use App\Models\Support\Ticket;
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

/** SLA politikası listesi. Talep bağı olan politika silinemez (talepler tarihsel vadelerini korur). */
class SupportSlaPoliciesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('plan'))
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
                DeleteAction::make()->iconButton()->hidden(fn (SupportSlaPolicy $record): bool => $record->trashed() || Ticket::query()->withTrashed()->where('sla_policy_id', $record->getKey())->exists()),
                RestoreAction::make()->iconButton(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
