<?php

namespace App\Filament\Resources\Licensing\Licenses\RelationManagers;

use App\Filament\Actions\Licensing\ActivationActions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Lisansın alan adı bağları: salt okunur liste ve "Bağı Sıfırla" eylemi. */
class ActivationsRelationManager extends RelationManager
{
    protected static string $relationship = 'activations';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('license_panel.tabs.activations');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('domain')
            ->emptyStateHeading(__('license_panel.empty.activations'))
            ->columns([
                TextColumn::make('domain')->label(__('license_panel.fields.domain'))->fontFamily(FontFamily::Mono)->copyable()->searchable(),
                TextColumn::make('status')->label(__('license_panel.fields.status'))->badge(),
                TextColumn::make('last_seen_at')->label(__('license_panel.fields.last_seen_at'))->since()->dateTimeTooltip()->sortable(),
                TextColumn::make('reported_version')->label(__('license_panel.fields.reported_version'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextColumn::make('last_ip')->label(__('license_panel.fields.last_ip'))->fontFamily(FontFamily::Mono)->placeholder('—'),
            ])
            ->defaultSort('last_seen_at', 'desc')
            ->headerActions([])
            ->recordActions([
                ActivationActions::release(),
            ])
            ->toolbarActions([]);
    }
}
