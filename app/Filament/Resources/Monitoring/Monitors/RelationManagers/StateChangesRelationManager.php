<?php

namespace App\Filament\Resources\Monitoring\Monitors\RelationManagers;

use App\Filament\Resources\Monitoring\Incidents\IncidentResource;
use App\Models\Monitoring\StateChange;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Zaman çizelgesi: durum değişimleri, kanıtlarıyla (HTTP kodu, gecikme, hata kodu), en yeni üstte. Salt okunur. */
class StateChangesRelationManager extends RelationManager
{
    protected static string $relationship = 'stateChanges';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedQueueList;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('monitoring_panel.tabs.timeline');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('changed_at')
            ->columns([
                TextColumn::make('changed_at')->label(__('monitoring_panel.fields.changed_at'))->dateTime()->sortable(),
                TextColumn::make('from_state')->label(__('monitoring_panel.fields.from_state'))->badge()->placeholder('—'),
                TextColumn::make('to_state')->label(__('monitoring_panel.fields.to_state'))->badge(),
                TextColumn::make('reason')
                    ->label(__('monitoring_panel.fields.state_reason'))
                    ->formatStateUsing(fn ($state): string => __('monitoring.reasons.'.$state->value)),
                TextColumn::make('http_status')->label(__('monitoring_panel.fields.http_status'))->placeholder('—'),
                TextColumn::make('latency_ms')->label(__('monitoring_panel.fields.latency'))->suffix(' ms')->placeholder('—'),
                TextColumn::make('failure_code')
                    ->label(__('monitoring_panel.fields.failure_code'))
                    ->formatStateUsing(fn ($state): string => __('monitoring.failure_codes.'.$state->value))
                    ->placeholder('—'),
                TextColumn::make('incident.public_id')
                    ->label(__('monitoring_panel.fields.incident'))
                    ->limit(10)
                    ->url(fn (StateChange $record): ?string => $record->incident === null ? null : IncidentResource::getUrl('view', ['record' => $record->incident]))
                    ->placeholder('—'),
            ])
            ->defaultSort('changed_at', 'desc')
            ->emptyStateHeading(__('monitoring_panel.empty.state_changes'))
            ->paginated([10, 25, 50]);
    }
}
