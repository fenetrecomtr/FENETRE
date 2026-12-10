<?php

namespace App\Filament\Resources\Monitoring\Incidents\Tables;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentStatus;
use App\Enums\Monitoring\IncidentType;
use App\Filament\Resources\Monitoring\Incidents\Actions\IncidentActions;
use App\Filament\Resources\Monitoring\Support\DurationFormatter;
use App\Models\Customer;
use App\Models\Monitoring\MonitoringIncident;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Olay listesi: en yeni üstte; açıkken süre canlı hesaplanır. */
class IncidentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['monitor.installation.customer', 'component', 'acknowledger']))
            ->columns([
                TextColumn::make('started_at')->label(__('monitoring_panel.fields.started_at'))->since()->dateTimeTooltip()->sortable(),
                TextColumn::make('monitor.installation.label')->label(__('monitoring_panel.fields.installation'))->searchable()->weight('medium')->placeholder('—'),
                TextColumn::make('component.name')->label(__('monitoring_panel.fields.component'))->placeholder('—')->toggleable(),
                TextColumn::make('monitor.installation.customer.name')->label(__('monitoring_panel.fields.customer'))->searchable()->placeholder('—'),
                TextColumn::make('type')->label(__('monitoring_panel.fields.type'))->badge()->color('gray'),
                TextColumn::make('peak_state')->label(__('monitoring_panel.fields.peak_state'))->badge()->sortable(),
                TextColumn::make('status')->label(__('monitoring_panel.fields.status'))->badge()->sortable(),
                TextColumn::make('duration')
                    ->label(__('monitoring_panel.fields.duration'))
                    ->state(fn (MonitoringIncident $record): ?string => DurationFormatter::seconds(
                        $record->duration_seconds ?? ($record->isActive() ? (int) $record->started_at->diffInSeconds(now()) : null),
                    ))
                    ->placeholder('—'),
                TextColumn::make('acknowledger.name')->label(__('monitoring_panel.fields.acknowledged_by'))->placeholder('—')->toggleable(),
                TextColumn::make('notification_count')->label(__('monitoring_panel.fields.notification_count'))->numeric()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('started_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('monitoring_panel.fields.status'))->options(IncidentStatus::class)->multiple(),
                SelectFilter::make('type')->label(__('monitoring_panel.fields.type'))->options(IncidentType::class)->multiple(),
                SelectFilter::make('peak_state')->label(__('monitoring_panel.fields.peak_state'))->options(HealthState::class)->multiple(),
                SelectFilter::make('customer')
                    ->label(__('monitoring_panel.fields.customer'))
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => Customer::query()->where('name', 'like', '%'.$search.'%')->orderBy('name')->limit(50)->pluck('name', 'id')->all())
                    ->getOptionLabelUsing(fn ($value): ?string => Customer::query()->whereKey($value)->value('name'))
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('monitor.installation', fn (Builder $installations) => $installations->where('customer_id', $data['value']))
                        : $query),
                Filter::make('started')
                    ->label(__('monitoring_panel.filters.date_range'))
                    ->schema([
                        DatePicker::make('from')->label(__('monitoring_panel.filters.from')),
                        DatePicker::make('until')->label(__('monitoring_panel.filters.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $inner, string $date): Builder => $inner->whereDate('started_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $inner, string $date): Builder => $inner->whereDate('started_at', '<=', $date))),
            ])
            ->persistFiltersInSession()
            ->recordActions([
                ViewAction::make()->iconButton(),
                ActionGroup::make([
                    IncidentActions::acknowledge(),
                    IncidentActions::addUpdate(),
                    IncidentActions::addPublicUpdate(),
                    IncidentActions::publish(),
                    IncidentActions::unpublish(),
                    IncidentActions::resolve(),
                ]),
            ])
            ->poll('30s')
            ->emptyStateHeading(__('monitoring_panel.empty.incidents'))
            ->emptyStateIcon(Heroicon::OutlinedBellAlert);
    }
}
