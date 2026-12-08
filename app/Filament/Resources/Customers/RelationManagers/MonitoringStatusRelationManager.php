<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Enums\Monitoring\MonitorSource;
use App\Filament\Resources\Monitoring\Monitors\MonitorResource;
use App\Models\Installation;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Engine\MonitorProvisioner;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Müşteri kaydının "İzleme" sekmesi: kurulumların sağlık durumu, son sinyaller ve sürüm. Salt okunur özet;
 * ayrıntı ve işlemler izleyici sayfasındadır. İzleyicisi olmayan kurulum için "İzlemeyi Başlat" eylemi vardır.
 */
class MonitoringStatusRelationManager extends RelationManager
{
    protected static string $relationship = 'installations';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedSignal;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('viewAny', InstallationMonitor::class);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('monitoring_panel.customer.tab');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('monitor'))
            ->columns([
                TextColumn::make('label')->label(__('monitoring_panel.fields.installation'))->searchable(),
                TextColumn::make('domain')->label(__('monitoring_panel.fields.domain'))->fontFamily(FontFamily::Mono)->copyable()->placeholder('—'),
                TextColumn::make('monitor.state')
                    ->label(__('monitoring_panel.fields.state'))
                    ->badge()
                    ->placeholder(__('monitoring_panel.customer.not_monitored')),
                TextColumn::make('monitor.last_probe_at')->label(__('monitoring_panel.fields.last_probe_at'))->since()->dateTimeTooltip()->placeholder('—'),
                TextColumn::make('monitor.last_passive_at')->label(__('monitoring_panel.fields.last_passive_at'))->since()->dateTimeTooltip()->placeholder('—'),
                TextColumn::make('monitor.reported_version')->label(__('monitoring_panel.fields.version'))->fontFamily(FontFamily::Mono)->placeholder('—'),
            ])
            ->recordActions([
                Action::make('watch')
                    ->label(__('monitoring_panel.customer.watch'))
                    ->icon(Heroicon::OutlinedEye)
                    ->visible(fn (Installation $record): bool => $record->monitor !== null && Gate::allows('view', $record->monitor))
                    ->url(fn (Installation $record): string => MonitorResource::getUrl('view', ['record' => $record->monitor])),
                Action::make('startMonitoring')
                    ->label(__('monitoring_panel.customer.start'))
                    ->icon(Heroicon::OutlinedPlay)
                    ->visible(fn (Installation $record): bool => $record->monitor === null && Gate::allows('create', InstallationMonitor::class))
                    ->requiresConfirmation()
                    ->action(function (Installation $record): void {
                        Gate::authorize('create', InstallationMonitor::class);
                        app(MonitorProvisioner::class)->ensureFor($record, MonitorSource::Manual);

                        Notification::make()->success()->title(__('monitoring_panel.customer.started'))->send();
                    }),
            ])
            ->emptyStateHeading(__('monitoring_panel.empty.customer_installations'));
    }
}
