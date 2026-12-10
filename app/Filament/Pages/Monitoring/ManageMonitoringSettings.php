<?php

namespace App\Filament\Pages\Monitoring;

use App\Auth\Concerns\GuardsSettingsPage;
use App\Auth\Permission;
use App\Filament\Resources\Monitoring\Support\MonitoringSettingsDefaults;
use App\Settings\MonitoringSettings;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * İzleme eşikleri, bildirim ve saklama ayarları. Davranışı değiştirdiği için kaydetmek kritik izin ve parola
 * doğrulaması ister; tüm alanlar bu yüzden "kritik alan" sayılır. Altyapı değerleri (özel ağ hedefleri, Reverb)
 * burada gösterilmez; yalnız ortam dosyasındadır.
 */
class ManageMonitoringSettings extends SettingsPage
{
    use GuardsSettingsPage;

    protected static string $settings = MonitoringSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 95;

    protected static ?string $slug = 'monitoring-settings';

    protected static function requiredPermission(): Permission
    {
        return Permission::MonitoringSettingsView;
    }

    protected static function managePermission(): Permission
    {
        return Permission::MonitoringSettingsManage;
    }

    protected static function criticalPermission(): ?Permission
    {
        return Permission::MonitoringSettingsManage;
    }

    /** @return list<string> */
    protected static function criticalFields(): array
    {
        return array_keys(MonitoringSettingsDefaults::all());
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.system');
    }

    public static function getNavigationLabel(): string
    {
        return __('monitoring_panel.settings.title');
    }

    public function getTitle(): string
    {
        return __('monitoring_panel.settings.title');
    }

    /** @param  array<string, mixed>  $data */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->withoutUnauthorizedCriticalFields($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('resetDefaults')
                ->label(__('monitoring_panel.settings.reset'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->visible(fn (): bool => $this->canEdit())
                ->requiresConfirmation()
                ->modalDescription(__('monitoring_panel.settings.reset_description'))
                ->action(function (): void {
                    $this->form->fill(MonitoringSettingsDefaults::all());

                    Notification::make()->info()->title(__('monitoring_panel.settings.reset_done'))->send();
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('monitoring_panel.settings.sections.probe'))->icon(Heroicon::OutlinedSignal)->columns(3)->schema([
                Toggle::make('enabled')->label(__('monitoring_panel.settings.fields.enabled'))->helperText(__('monitoring_panel.settings.help.enabled'))->columnSpanFull(),
                TextInput::make('default_probe_path')
                    ->label(__('monitoring_panel.settings.fields.default_probe_path'))
                    ->helperText(__('monitoring_panel.settings.help.default_probe_path'))
                    ->required()->maxLength(120)->startsWith('/')->extraInputAttributes(['class' => 'font-mono']),
                $this->number('probe_interval_seconds', 30, 3600, 'seconds'),
                $this->number('retry_interval_seconds', 5, 3600, 'seconds')
                    ->rule(fn (Get $get): Closure => $this->mustBeLess($get, 'probe_interval_seconds', 'retry_below_interval')),
                $this->number('probe_timeout_seconds', 1, 60, 'seconds'),
                $this->number('down_after_failures', 1, 10),
                $this->number('up_after_successes', 1, 10),
                Toggle::make('allow_http_probes')->label(__('monitoring_panel.settings.fields.allow_http_probes'))->helperText(__('monitoring_panel.settings.help.allow_http_probes')),
            ]),
            Section::make(__('monitoring_panel.settings.sections.degraded'))->icon(Heroicon::OutlinedExclamationTriangle)->columns(3)->schema([
                $this->number('degraded_latency_ms', 100, 60000, 'ms'),
                $this->number('degraded_slow_count', 1, 10),
                $this->number('degraded_failure_ratio_percent', 1, 100, 'percent'),
            ]),
            Section::make(__('monitoring_panel.settings.sections.stale'))->icon(Heroicon::OutlinedClock)->columns(3)->schema([
                $this->number('stale_probe_multiplier', 2, 100),
                $this->number('stale_after_minutes', 5, 100000, 'minutes'),
                $this->number('lost_after_days', 1, 365, 'days'),
            ]),
            Section::make(__('monitoring_panel.settings.sections.flapping'))->icon(Heroicon::OutlinedArrowsUpDown)->columns(4)->schema([
                $this->number('flap_window', 5, 50),
                $this->number('flap_start_percent', 1, 100, 'percent'),
                $this->number('flap_stop_percent', 0, 99, 'percent')
                    ->rule(fn (Get $get): Closure => $this->mustBeLess($get, 'flap_start_percent', 'flap_stop_below_start')),
                $this->number('flap_min_results', 3, 50)
                    ->rule(fn (Get $get): Closure => $this->mustBeAtMost($get, 'flap_window', 'flap_min_within_window')),
            ]),
            Section::make(__('monitoring_panel.settings.sections.certificate'))->icon(Heroicon::OutlinedLockClosed)->columns(3)->schema([
                $this->number('tls_warn_days', 0, 365, 'days'),
                $this->number('tls_degraded_days', 0, 90, 'days')
                    ->rule(fn (Get $get): Closure => $this->mustBeAtMost($get, 'tls_warn_days', 'tls_degraded_within_warn')),
            ]),
            Section::make(__('monitoring_panel.settings.sections.notifications'))->icon(Heroicon::OutlinedBell)->columns(3)->schema([
                $this->number('reminder_minutes', 5, 1440, 'minutes'),
                $this->number('storm_threshold', 2, 1000),
                $this->number('storm_window_minutes', 1, 60, 'minutes'),
            ]),
            Section::make(__('monitoring_panel.settings.sections.global_brake'))->icon(Heroicon::OutlinedShieldExclamation)->columns(3)->schema([
                $this->number('global_outage_ratio_percent', 1, 100, 'percent'),
                $this->number('global_outage_min_monitors', 2, 1000),
            ]),
            Section::make(__('monitoring_panel.settings.sections.retention'))->icon(Heroicon::OutlinedArchiveBox)->columns(3)->schema([
                $this->number('raw_retention_days', 1, 90, 'days'),
                $this->number('hourly_retention_days', 7, 365, 'days')
                    ->rule(fn (Get $get): Closure => $this->mustBeMoreThan($get, 'raw_retention_days', 'retention_order')),
                $this->number('daily_retention_days', 30, 1825, 'days')
                    ->rule(fn (Get $get): Closure => $this->mustBeMoreThan($get, 'hourly_retention_days', 'retention_order')),
            ]),
            Section::make(__('monitoring_panel.settings.sections.sla'))->icon(Heroicon::OutlinedFlag)->columns(3)->schema([
                TextInput::make('default_sla_target')
                    ->label(__('monitoring_panel.settings.fields.default_sla_target'))
                    ->helperText(__('monitoring_panel.settings.help.default_sla_target'))
                    ->required()->numeric()->minValue(90)->maxValue(100)->step('0.001')->suffix('%')
                    ->dehydrateStateUsing(fn ($state): string => (string) $state),
                Toggle::make('degraded_counts_as_downtime')
                    ->label(__('monitoring_panel.settings.fields.degraded_counts_as_downtime'))
                    ->helperText(__('monitoring_panel.settings.help.degraded_counts_as_downtime')),
            ]),
            Section::make(__('monitoring_panel.settings.sections.public'))->icon(Heroicon::OutlinedGlobeAlt)->schema([
                Toggle::make('public_status_enabled')
                    ->label(__('monitoring_panel.settings.fields.public_status_enabled'))
                    ->helperText(__('monitoring_panel.settings.help.public_status_enabled')),
            ]),
        ]);
    }

    /** Aralık sınırlı tamsayı alanı; etiket/açıklama `monitoring_panel.settings` altındadır, varsayılan yardım metninde yazılır. */
    private function number(string $field, int $min, int $max, ?string $unit = null): TextInput
    {
        $default = MonitoringSettingsDefaults::all()[$field];

        $input = TextInput::make($field)
            ->label(__('monitoring_panel.settings.fields.'.$field))
            ->helperText(__('monitoring_panel.settings.help.'.$field).' '.__('monitoring_panel.settings.default_value', ['value' => $default.($unit === null ? '' : ' '.__('monitoring_panel.units.'.$unit))]))
            ->required()
            ->numeric()
            ->integer()
            ->minValue($min)
            ->maxValue($max);

        return $unit === null ? $input : $input->suffix(__('monitoring_panel.units.'.$unit));
    }

    /** Değer, başka bir alandan KÜÇÜK olmalı. */
    private function mustBeLess(Get $get, string $other, string $messageKey): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($get, $other, $messageKey): void {
            if (is_numeric($value) && is_numeric($get($other)) && (int) $value >= (int) $get($other)) {
                $fail(__('monitoring_panel.settings.validation.'.$messageKey));
            }
        };
    }

    /** Değer, başka bir alandan BÜYÜK olamaz (eşit olabilir). */
    private function mustBeAtMost(Get $get, string $other, string $messageKey): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($get, $other, $messageKey): void {
            if (is_numeric($value) && is_numeric($get($other)) && (int) $value > (int) $get($other)) {
                $fail(__('monitoring_panel.settings.validation.'.$messageKey));
            }
        };
    }

    /** Değer, başka bir alandan BÜYÜK olmalı. */
    private function mustBeMoreThan(Get $get, string $other, string $messageKey): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($get, $other, $messageKey): void {
            if (is_numeric($value) && is_numeric($get($other)) && (int) $value <= (int) $get($other)) {
                $fail(__('monitoring_panel.settings.validation.'.$messageKey));
            }
        };
    }
}
