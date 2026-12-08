<?php

namespace App\Filament\Resources\Licensing\Licenses\RelationManagers;

use App\Auth\Permission;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/** Lisansın son API çağrıları (salt okunur). Ham anahtar günlükte bulunmaz. */
class CheckLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'checkLogs';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('license_panel.tabs.check_logs');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows(Permission::LicenseCheckLogsView->value);
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('request_id')
            ->emptyStateHeading(__('license_panel.empty.check_logs'))
            ->columns([
                TextColumn::make('created_at')->label(__('license_panel.fields.time'))->dateTime()->sortable(),
                TextColumn::make('endpoint')->label(__('license_panel.fields.endpoint'))->badge(),
                TextColumn::make('outcome')->label(__('license_panel.fields.outcome'))->badge(),
                TextColumn::make('domain')->label(__('license_panel.fields.domain'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextColumn::make('client_version')->label(__('license_panel.fields.client_version'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextColumn::make('ip')->label(__('license_panel.fields.ip'))->fontFamily(FontFamily::Mono),
            ])
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(10)
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
