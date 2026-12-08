<?php

namespace App\Filament\Resources\Licensing\Licenses\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Lisansın modül talepleri (salt okunur; talepler "Modül Talepleri" ekranında işlenir). */
class ModuleRequestsRelationManager extends RelationManager
{
    protected static string $relationship = 'moduleRequests';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('license_panel.tabs.module_requests');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->emptyStateHeading(__('license_panel.empty.module_requests'))
            ->modifyQueryUsing(fn ($query) => $query->with('module'))
            ->columns([
                TextColumn::make('module.name')->label(__('license_panel.fields.module')),
                TextColumn::make('status')->label(__('license_panel.fields.status'))->badge(),
                TextColumn::make('request_count')->label(__('license_panel.fields.request_count')),
                TextColumn::make('last_requested_at')->label(__('license_panel.fields.last_requested_at'))->since()->dateTimeTooltip()->sortable(),
            ])
            ->defaultSort('last_requested_at', 'desc')
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
