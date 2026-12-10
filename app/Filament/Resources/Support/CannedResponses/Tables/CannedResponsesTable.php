<?php

namespace App\Filament\Resources\Support\CannedResponses\Tables;

use App\Enums\Support\CannedResponseScope;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CannedResponsesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['queue', 'owner']))
            ->columns([
                TextColumn::make('title')->label(__('support_panel.canned.title'))->searchable(),
                TextColumn::make('shortcut')->label(__('support_panel.canned.shortcut'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextColumn::make('scope')->label(__('support_panel.canned.scope'))->badge(),
                TextColumn::make('queue.name')->label(__('support_panel.canned.queue'))->placeholder(__('support_panel.canned.all_queues')),
                TextColumn::make('owner.name')->label(__('support_panel.canned.owner'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('usage_count')->label(__('support_panel.canned.usage'))->numeric()->sortable(),
                IconColumn::make('is_active')->label(__('support_panel.fields.active'))->boolean(),
            ])
            ->defaultSort('usage_count', 'desc')
            ->filters([
                SelectFilter::make('scope')->label(__('support_panel.canned.scope'))->options(CannedResponseScope::class),
                TrashedFilter::make(),
            ])
            ->recordActions([EditAction::make()->iconButton(), DeleteAction::make()->iconButton(), RestoreAction::make()->iconButton()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()->authorizeIndividualRecords('delete')])]);
    }
}
