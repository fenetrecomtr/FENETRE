<?php

namespace App\Filament\Resources\Monitoring\Monitors\Tables;

use App\Auth\Permission;
use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentStatus;
use App\Enums\Monitoring\MonitorSource;
use App\Filament\Resources\Monitoring\Monitors\Actions\MonitorActions;
use App\Filament\Resources\Monitoring\Monitors\MonitorResource;
use App\Filament\Resources\Monitoring\Support\MonitorMetrics;
use App\Filament\Resources\Monitoring\Support\StatePresentation;
use App\Jobs\Monitoring\RunSingleProbe;
use App\Models\Customer;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MaintenanceWindow;
use App\Services\Monitoring\Core\MonitorLifecycle;
use App\Services\Monitoring\Engine\HealthEvaluator;
use App\Settings\MonitoringSettings;
use Carbon\CarbonImmutable;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;

/** İzleyici listesi: önem sırasına göre durum, uptime, gecikme ve sinyal zamanları. */
class MonitorsTable
{
    /** "Şimdi Denetle" toplu eyleminde en çok işlenecek kayıt. */
    private const BULK_CHECK_LIMIT = 25;

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['installation.customer'])
                ->select($query->qualifyColumn('*'))
                ->addSelect([
                    'uptime_24h' => MonitorMetrics::permilleSubquery(1),
                    'uptime_30d' => MonitorMetrics::permilleSubquery(30),
                ]))
            ->columns([
                TextColumn::make('installation.label')
                    ->label(__('monitoring_panel.fields.installation'))
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->url(fn (InstallationMonitor $record): string => MonitorResource::getUrl('view', ['record' => $record])),
                TextColumn::make('installation.customer.name')
                    ->label(__('monitoring_panel.fields.customer'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('installation.domain')
                    ->label(__('monitoring_panel.fields.domain'))
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('state')
                    ->label(__('monitoring_panel.fields.state'))
                    ->badge()
                    ->sortable()
                    ->description(fn (InstallationMonitor $record): ?string => $record->state_reason === null ? null : Lang::string('monitoring.reasons.'.$record->state_reason->value))
                    ->tooltip(fn (InstallationMonitor $record): ?string => $record->state_since?->isoFormat('LLL')),
                TextColumn::make('uptime_24h')
                    ->label(__('monitoring_panel.fields.uptime_24h'))
                    ->formatStateUsing(fn ($state): string => self::percent($state))
                    ->sortable(),
                TextColumn::make('uptime_30d')
                    ->label(__('monitoring_panel.fields.uptime_30d'))
                    ->formatStateUsing(fn ($state): string => self::percent($state))
                    ->sortable(),
                TextColumn::make('last_latency_ms')
                    ->label(__('monitoring_panel.fields.last_latency_ms'))
                    ->suffix(' ms')
                    ->sortable()
                    ->color(fn (InstallationMonitor $record): ?string => $record->last_latency_ms !== null && $record->last_latency_ms > ($record->degraded_latency_ms ?? app(MonitoringSettings::class)->degraded_latency_ms) ? 'warning' : null)
                    ->placeholder('—'),
                TextColumn::make('last_probe_at')
                    ->label(__('monitoring_panel.fields.last_probe_at'))
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('last_passive_at')
                    ->label(__('monitoring_panel.fields.last_passive_at'))
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable()
                    ->color(fn (InstallationMonitor $record): ?string => $record->last_passive_at !== null
                        && $record->last_passive_at->lt(now()->subMinutes($record->stale_after_minutes ?? app(MonitoringSettings::class)->stale_after_minutes)) ? 'warning' : null)
                    ->placeholder('—'),
                TextColumn::make('reported_version')
                    ->label(__('monitoring_panel.fields.version'))
                    ->fontFamily(FontFamily::Mono)
                    ->placeholder('—'),
                TextColumn::make('tls_expires_at')
                    ->label(__('monitoring_panel.fields.tls_expires_at'))
                    ->date()
                    ->sortable()
                    ->color(fn (InstallationMonitor $record): ?string => match (true) {
                        $record->tls_expires_at === null => null,
                        $record->tls_expires_at->lt(now()->addDays(app(MonitoringSettings::class)->tls_degraded_days)) => 'danger',
                        $record->tls_expires_at->lt(now()->addDays(app(MonitoringSettings::class)->tls_warn_days)) => 'warning',
                        default => null,
                    })
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('source')
                    ->label(__('monitoring_panel.fields.source'))
                    ->badge()
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_enabled')
                    ->label(__('monitoring_panel.fields.is_enabled'))
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort(fn (Builder $query): Builder => self::bySeverity($query))
            ->filters([
                SelectFilter::make('state')->label(__('monitoring_panel.fields.state'))->options(HealthState::class)->multiple(),
                SelectFilter::make('customer')
                    ->label(__('monitoring_panel.fields.customer'))
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => Customer::query()->where('name', 'like', '%'.$search.'%')->orderBy('name')->limit(50)->pluck('name', 'id')->all())
                    ->getOptionLabelUsing(fn ($value): ?string => Customer::query()->whereKey($value)->value('name'))
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('installation', fn (Builder $installations) => $installations->where('customer_id', $data['value']))
                        : $query),
                SelectFilter::make('source')->label(__('monitoring_panel.fields.source'))->options(MonitorSource::class),
                TernaryFilter::make('probe_enabled')->label(__('monitoring_panel.fields.probe_enabled')),
                Filter::make('tls_soon')
                    ->label(__('monitoring_panel.filters.tls_soon'))
                    ->query(fn (Builder $query): Builder => $query->where('tls_expires_at', '<=', now()->addDays(app(MonitoringSettings::class)->tls_warn_days))),
                Filter::make('incident_24h')
                    ->label(__('monitoring_panel.filters.incident_24h'))
                    ->query(fn (Builder $query): Builder => $query->whereHas('incidents', fn (Builder $incidents) => $incidents->where('started_at', '>=', now()->subDay()))),
                Filter::make('open_incident')
                    ->label(__('monitoring_panel.filters.open_incident'))
                    ->query(fn (Builder $query): Builder => $query->whereHas('incidents', fn (Builder $incidents) => $incidents->where('status', '<>', IncidentStatus::Resolved))),
                TrashedFilter::make(),
            ])
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->recordActions([
                ViewAction::make()->iconButton(),
                MonitorActions::checkNow()->iconButton()->tooltip(__('monitoring_panel.actions.check_now')),
                ActionGroup::make([
                    MonitorActions::pause(),
                    MonitorActions::resume(),
                    MonitorActions::putInMaintenance(),
                    MonitorActions::restore(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    self::bulkPause(),
                    self::bulkResume(),
                    self::bulkAddToMaintenance(),
                    self::bulkCheck(),
                ]),
            ])
            ->poll('30s')
            ->emptyStateHeading(__('monitoring_panel.empty.monitors'))
            ->emptyStateIcon(Heroicon::OutlinedSignal);
    }

    /**
     * Önem sırası: en kötü durum üstte, aynı durumda en eski başlayan önde.
     *
     * @param  Builder<InstallationMonitor>  $query
     * @return Builder<InstallationMonitor>
     */
    public static function bySeverity(Builder $query): Builder
    {
        return $query->orderByRaw(StatePresentation::severityOrder($query->getQuery()->getGrammar(), $query->qualifyColumn('state')))->orderBy('state_since');
    }

    /** Binde değerini "99.9%" biçimine çevirir; veri yoksa "—". */
    private static function percent(mixed $permille): string
    {
        $percent = MonitorMetrics::permilleToPercent($permille);

        return $percent === null ? '—' : $percent.'%';
    }

    private static function bulkPause(): BulkAction
    {
        return BulkAction::make('bulkPause')
            ->label(__('monitoring_panel.actions.pause'))
            ->icon(Heroicon::OutlinedPauseCircle)
            ->authorizeIndividualRecords('update')
            ->requiresConfirmation()
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): void {
                self::toggleEnabled($records, false);
                Notification::make()->success()->title(__('monitoring_panel.notifications.paused'))->send();
            });
    }

    private static function bulkResume(): BulkAction
    {
        return BulkAction::make('bulkResume')
            ->label(__('monitoring_panel.actions.resume'))
            ->icon(Heroicon::OutlinedPlayCircle)
            ->authorizeIndividualRecords('update')
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): void {
                self::toggleEnabled($records, true);
                Notification::make()->success()->title(__('monitoring_panel.notifications.resumed'))->send();
            });
    }

    private static function bulkAddToMaintenance(): BulkAction
    {
        return BulkAction::make('bulkAddToMaintenance')
            ->label(__('monitoring_panel.actions.add_to_window'))
            ->icon(Heroicon::OutlinedWrenchScrewdriver)
            ->authorizeIndividualRecords('update')
            ->authorize(fn (): bool => (bool) auth()->user()?->can(Permission::MaintenanceWindowsManage->value))
            ->schema([
                Select::make('window')
                    ->label(__('monitoring_panel.fields.maintenance_window'))
                    ->options(fn (): array => MaintenanceWindow::query()->where('is_active', true)->where('applies_to_all', false)->orderByDesc('starts_at')->limit(50)->pluck('title', 'id')->all())
                    ->required()
                    ->native(false),
            ])
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, array $data): void {
                MaintenanceWindow::query()->findOrFail((int) $data['window'])->monitors()->syncWithoutDetaching($records->modelKeys());

                $evaluator = app(HealthEvaluator::class);

                foreach (self::monitors($records) as $monitor) {
                    $evaluator->onTick($monitor, CarbonImmutable::now());
                }

                Notification::make()->success()->title(__('monitoring_panel.notifications.added_to_window'))->send();
            });
    }

    private static function bulkCheck(): BulkAction
    {
        return BulkAction::make('bulkCheck')
            ->label(__('monitoring_panel.actions.check_now_bulk', ['max' => self::BULK_CHECK_LIMIT]))
            ->icon(Heroicon::OutlinedBolt)
            ->authorizeIndividualRecords('update')
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): void {
                $checkable = array_slice(
                    array_filter(self::monitors($records), fn (InstallationMonitor $monitor): bool => $monitor->is_enabled && $monitor->probe_enabled),
                    0,
                    self::BULK_CHECK_LIMIT,
                );

                // Her denetim kuyruğa yazılır: ağ beklemesi web isteğini tutmaz (sıralı 25 denetim PHP/Nginx zaman aşımını aşardı).
                if (! MonitorActions::consumeUserQuota(count($checkable))) {
                    Notification::make()->warning()->title(__('monitoring_panel.notifications.check_user_throttled'))->send();

                    return;
                }

                foreach ($checkable as $monitor) {
                    RunSingleProbe::dispatch($monitor->getKey());
                }

                Notification::make()->success()->title(trans_choice('monitoring_panel.notifications.bulk_queued', count($checkable)))->send();
            });
    }

    /** @param  Collection<int, Model>  $records */
    private static function toggleEnabled(Collection $records, bool $enabled): void
    {
        $lifecycle = app(MonitorLifecycle::class);

        foreach (self::monitors($records) as $monitor) {
            $lifecycle->setEnabled($monitor, $enabled);
        }
    }

    /**
     * Seçili kayıtlardan yalnız izleyicileri döndürür.
     *
     * @param  Collection<int, Model>  $records
     * @return list<InstallationMonitor>
     */
    private static function monitors(Collection $records): array
    {
        return array_values(array_filter($records->all(), fn (Model $record): bool => $record instanceof InstallationMonitor));
    }
}
