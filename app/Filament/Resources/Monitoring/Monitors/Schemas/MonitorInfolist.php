<?php

namespace App\Filament\Resources\Monitoring\Monitors\Schemas;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Monitoring\Support\MonitorMetrics;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Core\ThresholdsResolver;
use App\Settings\MonitoringSettings;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;

/** İzleyici detayı: durum başlığı, denetim yapılandırması, sinyaller, sertifika, dalgalılık ve SLA. */
class MonitorInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('monitoring_panel.sections.status'))
                ->icon(Heroicon::OutlinedSignal)
                ->columns(['default' => 1, 'md' => 4])
                ->schema([
                    TextEntry::make('state')
                        ->label(__('monitoring_panel.fields.state'))
                        ->badge()
                        ->size(TextSize::Large),
                    TextEntry::make('state_since')
                        ->label(__('monitoring_panel.fields.state_since'))
                        ->since()
                        ->dateTimeTooltip()
                        ->placeholder('—'),
                    TextEntry::make('state_reason')
                        ->label(__('monitoring_panel.fields.state_reason'))
                        ->formatStateUsing(fn ($state): ?string => $state === null ? null : Lang::string('monitoring.reasons.'.$state->value))
                        ->placeholder('—'),
                    TextEntry::make('reported_version')
                        ->label(__('monitoring_panel.fields.version'))
                        ->fontFamily(FontFamily::Mono)
                        ->placeholder('—'),
                ]),
            Section::make(__('monitoring_panel.sections.installation'))
                ->icon(Heroicon::OutlinedServerStack)
                ->columns(['default' => 1, 'md' => 4])
                ->schema([
                    TextEntry::make('installation.label')->label(__('monitoring_panel.fields.installation')),
                    TextEntry::make('installation.customer.name')
                        ->label(__('monitoring_panel.fields.customer'))
                        ->url(fn (InstallationMonitor $record): ?string => self::customerUrl($record)),
                    TextEntry::make('installation.domain')
                        ->label(__('monitoring_panel.fields.domain'))
                        ->fontFamily(FontFamily::Mono)
                        ->copyable()
                        ->placeholder('—'),
                    TextEntry::make('source')->label(__('monitoring_panel.fields.source'))->badge()->color('gray'),
                ]),
            Section::make(__('monitoring_panel.sections.probe'))
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->columns(['default' => 1, 'md' => 4])
                ->schema([
                    TextEntry::make('probe_target')
                        ->label(__('monitoring_panel.fields.probe_url'))
                        ->state(fn (InstallationMonitor $record): ?string => self::effectiveUrl($record))
                        ->fontFamily(FontFamily::Mono)
                        ->copyable()
                        ->suffix(fn (InstallationMonitor $record): string => $record->probe_url ? '' : ' ('.__('monitoring_panel.values.default').')')
                        ->placeholder(__('monitoring_panel.values.passive_only'))
                        ->columnSpan(2),
                    TextEntry::make('expected_status')->label(__('monitoring_panel.fields.expected_status'))->fontFamily(FontFamily::Mono),
                    TextEntry::make('expected_keyword')->label(__('monitoring_panel.fields.expected_keyword'))->placeholder('—'),
                    TextEntry::make('effective_interval')
                        ->label(__('monitoring_panel.fields.probe_interval_seconds'))
                        ->state(fn (InstallationMonitor $record): string => self::withSource($record, 'probe_interval_seconds', app(ThresholdsResolver::class)->for($record)->probeIntervalSeconds, 'seconds')),
                    TextEntry::make('effective_timeout')
                        ->label(__('monitoring_panel.fields.probe_timeout_seconds'))
                        ->state(fn (InstallationMonitor $record): string => self::withSource($record, 'probe_timeout_seconds', app(ThresholdsResolver::class)->for($record)->probeTimeoutSeconds, 'seconds')),
                    TextEntry::make('effective_latency')
                        ->label(__('monitoring_panel.fields.degraded_latency_ms'))
                        ->state(fn (InstallationMonitor $record): string => self::withSource($record, 'degraded_latency_ms', app(ThresholdsResolver::class)->for($record)->degradedLatencyMs, 'ms')),
                    TextEntry::make('effective_stale')
                        ->label(__('monitoring_panel.fields.stale_after_minutes'))
                        ->state(fn (InstallationMonitor $record): string => self::withSource($record, 'stale_after_minutes', app(ThresholdsResolver::class)->for($record)->staleAfterMinutes, 'minutes')),
                ]),
            Grid::make(['default' => 1, 'md' => 3])->schema([
                Section::make(__('monitoring_panel.sections.signals'))
                    ->icon(Heroicon::OutlinedClock)
                    ->schema([
                        TextEntry::make('last_probe_at')->label(__('monitoring_panel.fields.last_probe_at'))->since()->dateTimeTooltip()->placeholder('—'),
                        TextEntry::make('last_probe_ok_at')->label(__('monitoring_panel.fields.last_probe_ok_at'))->since()->dateTimeTooltip()->placeholder('—'),
                        TextEntry::make('last_passive_at')->label(__('monitoring_panel.fields.last_passive_at'))->since()->dateTimeTooltip()->placeholder('—'),
                        TextEntry::make('last_latency_ms')->label(__('monitoring_panel.fields.last_latency_ms'))->suffix(' ms')->placeholder('—'),
                    ]),
                Section::make(__('monitoring_panel.sections.certificate'))
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->schema([
                        TextEntry::make('tls_expires_at')->label(__('monitoring_panel.fields.tls_expires_at'))->date()->placeholder('—'),
                        TextEntry::make('tls_days_left')
                            ->label(__('monitoring_panel.fields.tls_days_left'))
                            ->state(fn (InstallationMonitor $record): ?int => $record->tls_expires_at === null ? null : (int) now()->startOfDay()->diffInDays($record->tls_expires_at->startOfDay(), false))
                            ->color(fn (?int $state): string => match (true) {
                                $state === null => 'gray',
                                $state <= app(MonitoringSettings::class)->tls_degraded_days => 'danger',
                                $state <= app(MonitoringSettings::class)->tls_warn_days => 'warning',
                                default => 'success',
                            })
                            ->placeholder('—'),
                    ]),
                Section::make(__('monitoring_panel.sections.stability'))
                    ->icon(Heroicon::OutlinedArrowsUpDown)
                    ->schema([
                        TextEntry::make('flap_score')
                            ->label(__('monitoring_panel.fields.flap_score'))
                            ->suffix('%')
                            ->badge()
                            ->color(fn (int $state): string => $state >= app(MonitoringSettings::class)->flap_start_percent ? 'info' : 'gray'),
                        TextEntry::make('is_flapping')
                            ->label(__('monitoring_panel.fields.is_flapping'))
                            ->formatStateUsing(fn (bool $state): string => $state ? __('monitoring_panel.on') : __('monitoring_panel.off')),
                        TextEntry::make('sla_target')
                            ->label(__('monitoring_panel.fields.sla_target'))
                            ->state(fn (InstallationMonitor $record): string => MonitorMetrics::plain((string) app(ThresholdsResolver::class)->for($record)->slaTarget).'%'),
                        TextEntry::make('consecutive_failures')->label(__('monitoring_panel.fields.consecutive_failures')),
                    ]),
            ]),
        ]);
    }

    /** Müşteri kaydına bağlantı; yalnız müşteriyi görme yetkisi olana verilir. */
    private static function customerUrl(InstallationMonitor $monitor): ?string
    {
        $customer = $monitor->installation?->customer;

        return $customer !== null && Gate::allows('view', $customer)
            ? CustomerResource::getUrl('view', ['record' => $customer])
            : null;
    }

    /** Etkin denetim adresi: özel adres ya da kurulum alan adı + varsayılan yol; alan adı yoksa null. */
    public static function effectiveUrl(InstallationMonitor $monitor): ?string
    {
        if (filled($monitor->probe_url)) {
            return $monitor->probe_url;
        }

        $domain = $monitor->installation?->domain;

        return filled($domain) ? 'https://'.$domain.'/'.ltrim(app(MonitoringSettings::class)->default_probe_path, '/') : null;
    }

    /** Etkin değer ve kaynağı: "60 sn (ayar)" ya da "30 sn (özel)". */
    private static function withSource(InstallationMonitor $monitor, string $attribute, int $effective, string $unit): string
    {
        return $effective.' '.__('monitoring_panel.units.'.$unit).' ('.__($monitor->{$attribute} === null ? 'monitoring_panel.values.setting' : 'monitoring_panel.values.custom').')';
    }
}
