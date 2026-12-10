<?php

namespace App\Support\Dashboard;

/**
 * Kontrol Paneli ölçümlerinin önbellek ve gerçek zamanlı kanal alanı. Her alanın kendi önbellek "çağı" ve
 * özel kanalı vardır (`panel.{değer}`); bir alandaki değişiklik yalnız o alanın ölçümlerini geçersiz kılar.
 */
enum DashboardDomain: string
{
    case Customers = 'customers';
    case Licenses = 'licenses';
    case Payments = 'payments';
    case Renewals = 'renewals';
    case Support = 'support';
    case Monitoring = 'monitoring';
    case ModuleRequests = 'module_requests';
    case Security = 'security';
    case Activity = 'activity';
    case Content = 'content';

    /** Bu alanın gerçek zamanlı kanalında yayın yapabilmek için gereken özel kanal adı. */
    public function channel(): string
    {
        return 'panel.'.$this->value;
    }
}
