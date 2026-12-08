<?php

namespace App\Filament\Resources\Monitoring\Monitors\Schemas;

use App\Filament\Resources\Monitoring\Support\MonitorConfigurationRules as Rules;
use App\Models\Customer;
use App\Models\Installation;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Licensing\DomainName;
use App\Settings\MonitoringSettings;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;

/**
 * İzleyici formu. Alan grupları düzenleme sayfasında bölüm, oluşturma sihirbazında adım olarak aynen kullanılır.
 * Boş bırakılan eşik alanları "ayar değeri" anlamına gelir; yardım metni geçerli varsayılanı gösterir.
 */
class MonitorForm
{
    /** Düzenleme formu: kurulum seçimi yoktur (kurulum izleyiciye bir kez bağlanır). */
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('monitoring_panel.sections.probe'))->icon(Heroicon::OutlinedSignal)->columns(2)->schema(self::probeFields()),
            Section::make(__('monitoring_panel.sections.thresholds'))->icon(Heroicon::OutlinedAdjustmentsHorizontal)->columns(2)->schema(self::thresholdFields()),
            Section::make(__('monitoring_panel.sections.notifications'))->icon(Heroicon::OutlinedBell)->schema(self::notificationFields()),
        ]);
    }

    /**
     * Sihirbaz 1. adım: müşteri ve kurulum (mevcut izleyicisiz kurulum ya da yeni kurulum).
     *
     * @return array<int, mixed>
     */
    public static function installationFields(): array
    {
        return [
            Select::make('customer_id')
                ->label(__('monitoring_panel.fields.customer'))
                ->options(fn (): array => Customer::query()->orderBy('name')->limit(100)->pluck('name', 'id')->all())
                ->getSearchResultsUsing(fn (string $search): array => Customer::query()->where('name', 'like', '%'.$search.'%')->orderBy('name')->limit(50)->pluck('name', 'id')->all())
                ->getOptionLabelUsing(fn ($value): ?string => Customer::query()->whereKey($value)->value('name'))
                ->searchable()
                ->required()
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('installation_id', null))
                ->columnSpanFull(),
            ToggleButtons::make('installation_mode')
                ->label(__('monitoring_panel.fields.installation_mode'))
                ->options([
                    'existing' => __('monitoring_panel.installation_modes.existing'),
                    'new' => __('monitoring_panel.installation_modes.new'),
                ])
                ->default('existing')
                ->inline()
                ->live()
                ->required()
                ->columnSpanFull(),
            Select::make('installation_id')
                ->label(__('monitoring_panel.fields.installation'))
                ->helperText(__('monitoring_panel.help.installation_without_monitor'))
                ->options(fn (Get $get): array => Installation::query()
                    ->where('customer_id', $get('customer_id'))
                    ->whereDoesntHave('monitor', fn ($query) => $query->withTrashed())
                    ->orderBy('label')
                    ->pluck('label', 'id')
                    ->all())
                ->searchable()
                ->required(fn (Get $get): bool => $get('installation_mode') !== 'new')
                ->visible(fn (Get $get): bool => $get('installation_mode') !== 'new')
                ->live()
                ->columnSpanFull(),
            TextInput::make('new_label')
                ->label(__('monitoring_panel.fields.installation_label'))
                ->maxLength(150)
                ->required(fn (Get $get): bool => $get('installation_mode') === 'new')
                ->visible(fn (Get $get): bool => $get('installation_mode') === 'new'),
            TextInput::make('new_domain')
                ->label(__('monitoring_panel.fields.domain'))
                ->helperText(__('monitoring_panel.help.domain'))
                ->maxLength(DomainName::MAX_LENGTH)
                ->regex(DomainName::PATTERN)
                ->extraInputAttributes(['class' => 'font-mono'])
                ->live(onBlur: true)
                ->visible(fn (Get $get): bool => $get('installation_mode') === 'new'),
        ];
    }

    /**
     * Denetim alanları (aktif probe).
     *
     * @return array<int, mixed>
     */
    public static function probeFields(): array
    {
        return [
            Toggle::make('probe_enabled')
                ->label(__('monitoring_panel.fields.probe_enabled'))
                ->helperText(__('monitoring_panel.help.probe_enabled'))
                ->default(true)
                ->live()
                ->columnSpanFull(),
            TextInput::make('probe_url')
                ->label(__('monitoring_panel.fields.probe_url'))
                ->helperText(__('monitoring_panel.help.probe_url'))
                ->url()
                ->maxLength(2048)
                ->placeholder(fn (): string => 'https://'.__('monitoring_panel.help.domain_placeholder').app(MonitoringSettings::class)->default_probe_path)
                ->extraInputAttributes(['class' => 'font-mono'])
                ->rule(fn (Get $get, ?InstallationMonitor $record) => Rules::probeUrl(fn (): ?string => self::domainOf($get, $record)))
                ->disabled(fn (Get $get): bool => ! $get('probe_enabled'))
                ->columnSpanFull(),
            ToggleButtons::make('probe_method')
                ->label(__('monitoring_panel.fields.probe_method'))
                ->options(['GET' => 'GET', 'HEAD' => 'HEAD'])
                ->default('GET')
                ->inline()
                ->live()
                ->disabled(fn (Get $get): bool => ! $get('probe_enabled')),
            TextInput::make('expected_status')
                ->label(__('monitoring_panel.fields.expected_status'))
                ->helperText(__('monitoring_panel.help.expected_status'))
                ->default('200-299')
                ->required()
                ->maxLength(32)
                ->regex(Rules::EXPECTED_STATUS_PATTERN)
                ->extraInputAttributes(['class' => 'font-mono'])
                ->disabled(fn (Get $get): bool => ! $get('probe_enabled')),
            TextInput::make('expected_keyword')
                ->label(__('monitoring_panel.fields.expected_keyword'))
                ->helperText(__('monitoring_panel.help.expected_keyword'))
                ->maxLength(190)
                ->disabled(fn (Get $get): bool => ! $get('probe_enabled') || $get('probe_method') === 'HEAD')
                ->columnSpanFull(),
            self::override('probe_interval_seconds', 'probe_interval_seconds', Rules::INTERVAL, 'seconds'),
            self::override('probe_timeout_seconds', 'probe_timeout_seconds', Rules::TIMEOUT, 'seconds'),
        ];
    }

    /**
     * Eşikler ve hedef: boş = ayar değeri.
     *
     * @return array<int, mixed>
     */
    public static function thresholdFields(): array
    {
        return [
            self::override('degraded_latency_ms', 'degraded_latency_ms', Rules::DEGRADED_LATENCY, 'ms'),
            self::override('stale_after_minutes', 'stale_after_minutes', Rules::STALE_MINUTES, 'minutes'),
            TextInput::make('sla_target')
                ->label(__('monitoring_panel.fields.sla_target'))
                ->helperText(fn (): string => __('monitoring_panel.help.default_value', ['value' => app(MonitoringSettings::class)->default_sla_target.'%']))
                ->numeric()
                ->minValue(90)
                ->maxValue(100)
                ->step('0.001')
                ->suffix('%'),
        ];
    }

    /**
     * Bildirim tercihi.
     *
     * @return array<int, mixed>
     */
    public static function notificationFields(): array
    {
        return [
            Toggle::make('notifications_enabled')
                ->label(__('monitoring_panel.fields.notifications_enabled'))
                ->helperText(__('monitoring_panel.help.notifications_enabled'))
                ->default(true),
        ];
    }

    /**
     * Sihirbaz son adımı: seçimlerin salt okunur özeti ve "kaydedince hemen denetle" seçeneği.
     *
     * @return array<int, mixed>
     */
    public static function reviewFields(): array
    {
        return [
            TextEntry::make('review_customer')
                ->label(__('monitoring_panel.fields.customer'))
                ->state(fn (Get $get): ?string => Customer::query()->whereKey($get('customer_id'))->value('name')),
            TextEntry::make('review_installation')
                ->label(__('monitoring_panel.fields.installation'))
                ->state(fn (Get $get): ?string => $get('installation_mode') === 'new'
                    ? $get('new_label')
                    : Installation::query()->whereKey($get('installation_id'))->value('label')),
            TextEntry::make('review_domain')
                ->label(__('monitoring_panel.fields.domain'))
                ->state(fn (Get $get): ?string => self::domainOf($get, null))
                ->fontFamily(FontFamily::Mono)
                ->placeholder('—'),
            TextEntry::make('review_probe')
                ->label(__('monitoring_panel.fields.probe_enabled'))
                ->state(fn (Get $get): string => $get('probe_enabled') ? __('monitoring_panel.on') : __('monitoring_panel.off')),
            Toggle::make('check_after_create')
                ->label(__('monitoring_panel.fields.check_after_create'))
                ->default(true)
                ->dehydrated(false)
                ->columnSpanFull(),
        ];
    }

    /** Kurulumun alan adı: düzenlemede kaydın kurulumundan, oluşturmada seçilen/yazılan kurulumdan. */
    private static function domainOf(Get $get, ?InstallationMonitor $record): ?string
    {
        if ($record !== null) {
            return $record->installation?->domain;
        }

        if ($get('installation_mode') === 'new') {
            return filled($get('new_domain')) ? (string) $get('new_domain') : null;
        }

        return Installation::query()->whereKey($get('installation_id'))->value('domain');
    }

    /**
     * Ayarı geçersiz kılan sayısal alan; boş bırakılırsa ayar değeri geçerlidir.
     *
     * @param  array{0: int, 1: int}  $bounds
     */
    private static function override(string $field, string $setting, array $bounds, string $unit): TextInput
    {
        return TextInput::make($field)
            ->label(__('monitoring_panel.fields.'.$field))
            ->helperText(fn (): string => __('monitoring_panel.help.default_value', [
                'value' => app(MonitoringSettings::class)->{$setting}.' '.__('monitoring_panel.units.'.$unit),
            ]))
            ->numeric()
            ->integer()
            ->minValue($bounds[0])
            ->maxValue($bounds[1])
            ->suffix(__('monitoring_panel.units.'.$unit));
    }
}
