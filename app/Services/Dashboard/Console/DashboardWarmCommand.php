<?php

namespace App\Services\Dashboard\Console;

use App\Contracts\Dashboard\CustomerMetrics;
use App\Contracts\Dashboard\LicenseMetrics;
use App\Contracts\Dashboard\ModuleRequestMetrics;
use App\Contracts\Dashboard\RenewalMetrics;
use App\Contracts\Dashboard\RevenueMetrics;
use App\Contracts\Dashboard\SecurityMetrics;
use App\Contracts\Dashboard\SupportMetrics;
use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\DashboardRangePreset;
use App\Support\Dashboard\Security\SecurityAdvisor;
use App\Support\Dashboard\Security\SecurityAlertNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Sık kullanılan ölçümleri önceden hesaplar ve güvenlik uyarısı bildirimlerini değerlendirir; böylece ilk açılış yavaşlamaz (5 dakikada bir zamanlanır; ölçüm TTL'leriyle hizalı). */
#[Signature('dashboard:warm')]
#[Description('Kontrol Paneli ölçüm önbelleğini ısıtır')]
class DashboardWarmCommand extends Command
{
    public function handle(
        CustomerMetrics $customers,
        LicenseMetrics $licenses,
        RevenueMetrics $revenue,
        RenewalMetrics $renewals,
        SupportMetrics $support,
        ModuleRequestMetrics $moduleRequests,
        SecurityMetrics $security,
        SecurityAdvisor $advisor,
        SecurityAlertNotifier $notifier,
    ): int {
        $filter = DashboardFilter::forPreset(DashboardRangePreset::Last30Days);

        $customers->total();
        $customers->newInRange($filter);
        $customers->recent(5);
        $licenses->activeCount();
        $licenses->byStatus();
        $licenses->expiringWithin(30, 8);
        $revenue->collected($filter);
        $revenue->mrr($filter);
        $revenue->failures($filter, 8);
        $renewals->upcoming(30, 8);
        $support->openCount();
        $moduleRequests->open(8);
        $security->alerts();

        // Belirmiş güvenlik uyarıları için (kritik ya da ardışık altyapı hatası) yöneticilere bildirim.
        $notifier->notify($advisor->alerts());

        $this->components->info(__('dashboard_data.commands.warm_done'));

        return self::SUCCESS;
    }
}
