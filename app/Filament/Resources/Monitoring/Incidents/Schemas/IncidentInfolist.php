<?php

namespace App\Filament\Resources\Monitoring\Incidents\Schemas;

use App\Filament\Resources\Monitoring\Monitors\MonitorResource;
use App\Filament\Resources\Monitoring\Support\DurationFormatter;
use App\Models\Monitoring\MonitoringIncident;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;

/** Olay detayı: özet, süre göstergeleri (MTTA/MTTR), kök neden, postmortem ve birleşik zaman çizelgesi. */
class IncidentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('monitoring_panel.sections.incident'))
                ->icon(Heroicon::OutlinedBellAlert)
                ->columns(['default' => 1, 'md' => 4])
                ->schema([
                    TextEntry::make('status')->label(__('monitoring_panel.fields.status'))->badge(),
                    TextEntry::make('type')->label(__('monitoring_panel.fields.type'))->badge()->color('gray'),
                    TextEntry::make('peak_state')->label(__('monitoring_panel.fields.peak_state'))->badge(),
                    TextEntry::make('started_at')->label(__('monitoring_panel.fields.started_at'))->dateTime(),
                    TextEntry::make('component.name')
                        ->label(__('monitoring_panel.fields.component'))
                        ->visible(fn (MonitoringIncident $record): bool => $record->component_id !== null),
                    TextEntry::make('monitor.installation.label')
                        ->label(__('monitoring_panel.fields.installation'))
                        ->visible(fn (MonitoringIncident $record): bool => $record->monitor_id !== null)
                        ->url(fn (MonitoringIncident $record): ?string => $record->monitor !== null && Gate::allows('view', $record->monitor)
                            ? MonitorResource::getUrl('view', ['record' => $record->monitor])
                            : null),
                    TextEntry::make('monitor.installation.customer.name')->label(__('monitoring_panel.fields.customer'))
                        ->visible(fn (MonitoringIncident $record): bool => $record->monitor_id !== null),
                    TextEntry::make('monitor.installation.domain')->label(__('monitoring_panel.fields.domain'))->copyable()->placeholder('—')
                        ->visible(fn (MonitoringIncident $record): bool => $record->monitor_id !== null),
                    TextEntry::make('root_cause')
                        ->label(__('monitoring_panel.fields.root_cause'))
                        ->formatStateUsing(fn ($state): ?string => $state === null ? null : Lang::string('monitoring.reasons.'.$state->value))
                        ->placeholder('—'),
                ]),
            Section::make(__('monitoring_panel.sections.durations'))
                ->icon(Heroicon::OutlinedClock)
                ->columns(['default' => 1, 'md' => 4])
                ->schema([
                    TextEntry::make('mtta')
                        ->label(__('monitoring_panel.fields.mtta'))
                        ->helperText(__('monitoring_panel.help.mtta'))
                        ->state(fn (MonitoringIncident $record): ?string => $record->acknowledged_at === null ? null : DurationFormatter::seconds((int) $record->started_at->diffInSeconds($record->acknowledged_at)))
                        ->placeholder('—'),
                    TextEntry::make('mttr')
                        ->label(__('monitoring_panel.fields.mttr'))
                        ->helperText(__('monitoring_panel.help.mttr'))
                        ->state(fn (MonitoringIncident $record): ?string => DurationFormatter::seconds($record->duration_seconds))
                        ->placeholder('—'),
                    TextEntry::make('resolved_at')->label(__('monitoring_panel.fields.resolved_at'))->dateTime()->placeholder('—'),
                    TextEntry::make('resolve_reason')
                        ->label(__('monitoring_panel.fields.resolve_reason'))
                        ->formatStateUsing(fn ($state): ?string => $state?->getLabel())
                        ->placeholder('—'),
                ]),
            Section::make(__('monitoring_panel.fields.postmortem'))
                ->icon(Heroicon::OutlinedDocumentText)
                ->collapsible()
                ->schema([
                    TextEntry::make('postmortem')->hiddenLabel()->placeholder(__('monitoring_panel.empty.postmortem'))->prose(),
                ]),
            Section::make(__('monitoring_panel.sections.timeline'))
                ->icon(Heroicon::OutlinedQueueList)
                ->schema([
                    ViewEntry::make('timeline')->hiddenLabel()->view('filament.monitoring.incident-timeline'),
                ]),
        ]);
    }
}
