<?php

namespace App\Filament\Resources\Support\AssignmentRules\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

/** Kural listesi: sıra sürükleyerek değişir (`position`); kurallar sırayla değerlendirilir. */
class AssignmentRulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('support_panel.fields.name'))->searchable(),
                TextColumn::make('event')->label(__('support_panel.rules.event'))->badge(),
                TextColumn::make('conditions')->label(__('support_panel.rules.conditions'))->state(fn ($record): int => count($record->conditions ?? []))->badge()->color('gray'),
                TextColumn::make('actions')->label(__('support_panel.rules.actions'))->state(fn ($record): int => count($record->actions ?? []))->badge()->color('gray'),
                IconColumn::make('stop_on_match')->label(__('support_panel.rules.stop_on_match'))->boolean(),
                IconColumn::make('is_active')->label(__('support_panel.fields.active'))->boolean(),
            ])
            ->defaultSort('position')
            ->reorderable('position')
            ->filters([TrashedFilter::make()])
            ->recordActions([EditAction::make()->iconButton(), DeleteAction::make()->iconButton(), RestoreAction::make()->iconButton()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
