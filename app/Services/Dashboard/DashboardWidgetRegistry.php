<?php

namespace App\Services\Dashboard;

use App\Auth\Permission;
use App\Filament\Widgets\Dashboard\CustomerSummary;
use App\Filament\Widgets\Dashboard\ExpiringLicenses;
use App\Filament\Widgets\Dashboard\InstallationHealth;
use App\Filament\Widgets\Dashboard\ModuleRequests;
use App\Filament\Widgets\Dashboard\NewCustomers;
use App\Filament\Widgets\Dashboard\PaymentFailures;
use App\Filament\Widgets\Dashboard\RecentActivity;
use App\Filament\Widgets\Dashboard\RevenueSummary;
use App\Filament\Widgets\Dashboard\RevenueTrend;
use App\Filament\Widgets\Dashboard\SecurityAdvisorWidget;
use App\Filament\Widgets\Dashboard\ServicesSummary;
use App\Filament\Widgets\Dashboard\SupportSummary;
use App\Filament\Widgets\Dashboard\UpcomingRenewals;
use App\Filament\Widgets\Licensing\LicenseOverviewWidget;
use App\Filament\Widgets\Monitoring\FleetUptimeWidget;
use App\Filament\Widgets\Monitoring\OpenIncidentsWidget;
use Closure;

/**
 * Kontrol Paneli bileşenlerinin tek kaynağı (anahtar -> sınıf, izin, sıra, genişlik).
 *
 * Diğer alanlar kendi bileşenlerini `extend()` ile ekler; sınıfı henüz var olmayan girdiler sessizce atlanır, böylece
 * kayıt defteri bileşen yazılmadan da güvenle kalabilir. Kullanıcı verisi hiçbir zaman sınıf adı taşımaz: tercihler
 * yalnız burada kayıtlı anahtarlara bakar.
 */
final class DashboardWidgetRegistry
{
    /** Izgara sütun sayısı. */
    public const COLUMNS = 12;

    /** @var list<Closure(): iterable<WidgetDefinition>> */
    private static array $extensions = [];

    /** @param  Closure(): iterable<WidgetDefinition>  $extension */
    public static function extend(Closure $extension): void
    {
        self::$extensions[] = $extension;
    }

    /** Kayıtlı eklentileri temizler (testler için). */
    public static function flush(): void
    {
        self::$extensions = [];
    }

    /**
     * Sınıfı mevcut tüm tanımlar, anahtara göre.
     *
     * @return array<string, WidgetDefinition>
     */
    public static function all(): array
    {
        $definitions = [...self::defaults()];

        foreach (self::$extensions as $extension) {
            foreach ($extension() as $definition) {
                $definitions[] = $definition;
            }
        }

        $byKey = [];

        foreach ($definitions as $definition) {
            if ($definition->resolveClass() !== null) {
                $byKey[$definition->key] = $definition;
            }
        }

        uasort($byKey, fn (WidgetDefinition $a, WidgetDefinition $b): int => $a->defaultOrder <=> $b->defaultOrder);

        return $byKey;
    }

    public static function find(string $key): ?WidgetDefinition
    {
        return self::all()[$key] ?? null;
    }

    /** @return list<WidgetDefinition> */
    private static function defaults(): array
    {
        return [
            new WidgetDefinition('security_alerts', [SecurityAdvisorWidget::class], [Permission::SecurityAlertsView], 10, hideable: false),
            new WidgetDefinition('monitoring_summary', [InstallationHealth::class], [Permission::MonitoringView], 20),
            new WidgetDefinition('customer_stats', [CustomerSummary::class], [Permission::CustomersView], 30, defaultSpan: 6),
            // Bu üç bileşen önceki dalgalarda yazıldı ve kendi genişliğini sabitler; kullanıcı genişlik seçemez.
            new WidgetDefinition('license_overview', [LicenseOverviewWidget::class], [Permission::LicensesView], 35, defaultSpan: 6, allowedSpans: [6]),
            new WidgetDefinition('revenue_stats', [RevenueSummary::class], [Permission::PaymentsView], 40),
            new WidgetDefinition('revenue_trend', [RevenueTrend::class], [Permission::PaymentsView], 45, defaultSpan: 8),
            new WidgetDefinition('support_queue', [SupportSummary::class], [Permission::TicketsView], 50, defaultSpan: 4),
            new WidgetDefinition('services_summary', [ServicesSummary::class], [Permission::CmsPagesView], 55, defaultSpan: 6),
            new WidgetDefinition('upcoming_renewals', [UpcomingRenewals::class], [Permission::RenewalsView], 60, defaultSpan: 6),
            new WidgetDefinition('expiring_licenses', [ExpiringLicenses::class], [Permission::LicensesView], 70, defaultSpan: 6),
            new WidgetDefinition('payment_failures', [PaymentFailures::class], [Permission::PaymentsView], 80, defaultSpan: 6),
            new WidgetDefinition('module_requests', [ModuleRequests::class], [Permission::LicenseModuleRequestsView], 90, defaultSpan: 6),
            new WidgetDefinition('new_customers', [NewCustomers::class], [Permission::CustomersView], 100, defaultSpan: 6),
            new WidgetDefinition('open_incidents', [OpenIncidentsWidget::class], [Permission::IncidentsView], 105, defaultSpan: 6, allowedSpans: [6]),
            new WidgetDefinition('fleet_uptime', [FleetUptimeWidget::class], [Permission::MonitoringView], 108, defaultSpan: 6, allowedSpans: [6]),
            new WidgetDefinition('recent_activity', [RecentActivity::class], [Permission::ActivityLogView], 110),
        ];
    }
}
