<?php

namespace App\Filament\Pages\Monitoring;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Enums\Monitoring\AlertChannel;
use App\Enums\Monitoring\HealthState;
use App\Models\Monitoring\AlertSubscription;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * Kullanıcının kendi izleme uyarı abonelikleri: kanal başına (yönetici bildirimi, e-posta) en düşük durum ve
 * olay türü seçenekleri. Abonelik satırı olmayan yetkili kullanıcı varsayılanı (tüm uyarılar) alır; bu sayfa
 * kaydedildiğinde seçili kanallar açık satır olur, bu yüzden en az bir kanal seçili olmalıdır.
 */
/**
 * @property-read Schema $form
 */
class ManageAlertSubscriptions extends Page
{
    use AuthorizesByPermission;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?int $navigationSort = 40;

    protected static ?string $slug = 'monitoring-alerts';

    protected string $view = 'filament.monitoring.alert-subscriptions';

    /** @var array<string, array<string, mixed>>|null */
    public ?array $data = [];

    protected static function requiredPermission(): Permission
    {
        return Permission::MonitoringView;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.monitoring');
    }

    public static function getNavigationLabel(): string
    {
        return __('monitoring_panel.alerts.title');
    }

    public function getTitle(): string|Htmlable
    {
        return __('monitoring_panel.alerts.title');
    }

    public function mount(): void
    {
        $this->form->fill($this->currentState());
    }

    public function form(Schema $schema): Schema
    {
        $sections = array_map(fn (AlertChannel $channel): Section => $this->channelSection($channel), AlertChannel::cases());

        return $schema->components($sections)->statePath('data');
    }

    /** Seçimleri kaydeder: açık kanallar için satır yazar, kapalı kanalların satırını siler. */
    public function save(): void
    {
        $state = $this->form->getState();
        $user = $this->user();

        $enabled = array_filter(AlertChannel::cases(), fn (AlertChannel $channel): bool => (bool) ($state[$channel->value]['enabled'] ?? false));

        if ($enabled === []) {
            Notification::make()->danger()->title(__('monitoring_panel.alerts.need_one_channel'))->send();

            return;
        }

        DB::transaction(function () use ($state, $user): void {
            foreach (AlertChannel::cases() as $channel) {
                $values = $state[$channel->value];

                if (! $values['enabled']) {
                    AlertSubscription::query()->where('user_id', $user->getKey())->where('channel', $channel)->delete();

                    continue;
                }

                AlertSubscription::query()->updateOrCreate(
                    ['user_id' => $user->getKey(), 'channel' => $channel],
                    [
                        'min_state' => $values['min_state'],
                        'notify_flapping' => (bool) $values['notify_flapping'],
                        'notify_stale' => (bool) $values['notify_stale'],
                        'notify_recovery' => (bool) $values['notify_recovery'],
                        'notify_tls' => (bool) $values['notify_tls'],
                    ],
                );
            }
        });

        Notification::make()->success()->title(__('monitoring_panel.alerts.saved'))->send();
    }

    private function channelSection(AlertChannel $channel): Section
    {
        $key = $channel->value;
        $disabled = fn (Get $get): bool => ! $get('enabled');

        return Section::make($channel->getLabel())
            ->icon($channel === AlertChannel::Mail ? Heroicon::OutlinedEnvelope : Heroicon::OutlinedBell)
            ->columns(2)
            ->statePath($key)
            ->schema([
                Toggle::make('enabled')->label(__('monitoring_panel.alerts.enabled'))->live()->columnSpanFull(),
                Select::make('min_state')
                    ->label(__('monitoring_panel.alerts.min_state'))
                    ->helperText(__('monitoring_panel.alerts.min_state_help'))
                    ->options([
                        HealthState::Degraded->value => HealthState::Degraded->getLabel(),
                        HealthState::Down->value => HealthState::Down->getLabel(),
                    ])
                    ->native(false)
                    ->required()
                    ->disabled($disabled)
                    ->columnSpanFull(),
                Toggle::make('notify_flapping')->label(__('monitoring_panel.alerts.notify_flapping'))->disabled($disabled),
                Toggle::make('notify_stale')->label(__('monitoring_panel.alerts.notify_stale'))->disabled($disabled),
                Toggle::make('notify_recovery')->label(__('monitoring_panel.alerts.notify_recovery'))->disabled($disabled),
                Toggle::make('notify_tls')->label(__('monitoring_panel.alerts.notify_tls'))->disabled($disabled),
            ]);
    }

    /**
     * Form başlangıç durumu: kayıtlı satırlar; hiç satır yoksa role göre varsayılan (yönetim izni olan iki kanal,
     * diğerleri yalnız yönetici bildirimi) — kaydedilene kadar kalıcı değildir.
     *
     * @return array<string, array<string, mixed>>
     */
    private function currentState(): array
    {
        $user = $this->user();
        $rows = AlertSubscription::query()->where('user_id', $user->getKey())->get()->keyBy(fn (AlertSubscription $row): string => $row->channel->value);
        $managesMonitoring = $user->hasPermission(Permission::MonitoringManage);

        $state = [];

        foreach (AlertChannel::cases() as $channel) {
            $row = $rows->get($channel->value);

            $state[$channel->value] = $row === null
                ? [
                    'enabled' => $rows->isEmpty() && ($channel === AlertChannel::Database || $managesMonitoring),
                    'min_state' => HealthState::Degraded->value,
                    'notify_flapping' => true,
                    'notify_stale' => true,
                    'notify_recovery' => true,
                    'notify_tls' => true,
                ]
                : [
                    'enabled' => true,
                    'min_state' => $row->min_state->value,
                    'notify_flapping' => $row->notify_flapping,
                    'notify_stale' => $row->notify_stale,
                    'notify_recovery' => $row->notify_recovery,
                    'notify_tls' => $row->notify_tls,
                ];
        }

        return $state;
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
