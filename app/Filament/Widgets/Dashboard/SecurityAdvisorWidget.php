<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Contracts\Dashboard\SecurityMetrics;
use App\Filament\Widgets\Dashboard\Support\WidgetState;
use App\Livewire\Dashboard\Concerns\HasDashboardPlacement;
use App\Livewire\Dashboard\Concerns\RefreshesOnDomainChange;
use App\Models\User;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\Rows\SecurityAlert;
use App\Support\Dashboard\Security\SecurityAdvisor;
use App\Support\Dashboard\Security\SecurityAlertKey;
use App\Support\Dashboard\Security\SecurityAlertSnoozer;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Güvenlik danışmanı: hesaplanan güvenlik uyarılarını önem sırasıyla listeler. Metinlerde iç bilgi (e-posta, IP)
 * yoktur; yalnız sayı ve ilgili sayfaya bağlantı. Yetkili kullanıcı uyarıyı erteleyebilir (kritik uyarı en çok 24 saat).
 */
class SecurityAdvisorWidget extends Widget
{
    use AuthorizesWidgetByPermission;
    use HasDashboardPlacement;
    use RefreshesOnDomainChange;

    /** Hızlı erteleme süresi (saat). */
    private const SNOOZE_HOURS = 24;

    protected static ?int $sort = 10;

    protected string $view = 'filament.dashboard.security-advisor';

    protected int|string|array $columnSpan = 'full';

    protected static function requiredPermission(): Permission
    {
        return Permission::SecurityAlertsView;
    }

    protected function refreshDomains(): array
    {
        return [DashboardDomain::Security];
    }

    /** Uyarıyı bu kullanıcı için erteler; yetki ve üst sınır `SecurityAlertSnoozer` içinde denetlenir. */
    public function snooze(string $key): void
    {
        $alertKey = SecurityAlertKey::tryFrom($key);
        $user = auth()->user();

        if ($alertKey === null || ! $user instanceof User) {
            return;
        }

        try {
            app(SecurityAlertSnoozer::class)->snooze($user, $alertKey, self::SNOOZE_HOURS);
        } catch (AuthorizationException) {
            Notification::make()->title(__('dashboard_widgets.security.snooze_denied'))->danger()->send();

            return;
        }

        Notification::make()->title(__('dashboard_widgets.security.snoozed', ['hours' => self::SNOOZE_HOURS]))->success()->send();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $user = auth()->user();
        $result = app(SecurityMetrics::class)->alerts();
        $state = WidgetState::of($result);

        /** @var list<SecurityAlert> $alerts */
        $alerts = $state->hasValue() && $user instanceof User ? app(SecurityAdvisor::class)->visibleTo($user, (array) $result->value) : [];

        return [
            'state' => $state === WidgetState::Empty || ($state->hasValue() && $alerts === []) ? WidgetState::Empty : $state,
            'alerts' => $alerts,
            'asOf' => $result->asOf,
            'canSnooze' => $user instanceof User && $user->hasPermission(Permission::SecurityAlertsDismiss),
            'snoozeHours' => self::SNOOZE_HOURS,
        ];
    }
}
