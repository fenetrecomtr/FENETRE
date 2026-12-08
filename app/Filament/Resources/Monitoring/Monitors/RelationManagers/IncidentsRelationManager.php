<?php

namespace App\Filament\Resources\Monitoring\Monitors\RelationManagers;

use App\Filament\Resources\Monitoring\Incidents\IncidentResource;
use App\Filament\Resources\Monitoring\Support\DurationFormatter;
use App\Models\Monitoring\MonitoringIncident;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** İzleyicinin olayları: tür, en kötü durum, durum ve süre. Salt okunur; ayrıntı Olaylar sayfasındadır. */
class IncidentsRelationManager extends RelationManager
{
    protected static string $relationship = 'incidents';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedBellAlert;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('monitoring_panel.tabs.incidents');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('public_id')
            ->columns([
                TextColumn::make('started_at')->label(__('monitoring_panel.fields.started_at'))->dateTime()->sortable(),
                TextColumn::make('type')->label(__('monitoring_panel.fields.type'))->badge(),
                TextColumn::make('peak_state')->label(__('monitoring_panel.fields.peak_state'))->badge(),
                TextColumn::make('status')->label(__('monitoring_panel.fields.status'))->badge(),
                TextColumn::make('duration')
                    ->label(__('monitoring_panel.fields.duration'))
                    ->state(fn (MonitoringIncident $record): ?string => DurationFormatter::seconds(
                        $record->duration_seconds ?? ($record->isActive() ? (int) $record->started_at->diffInSeconds(now()) : null),
                    )),
            ])
            ->defaultSort('started_at', 'desc')
            ->recordActions([
                ViewAction::make()->url(fn (MonitoringIncident $record): string => IncidentResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading(__('monitoring_panel.empty.incidents'));
    }
}
