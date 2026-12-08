<?php

use App\Providers\AppServiceProvider;
use App\Providers\BillingServiceProvider;
use App\Providers\CommsServiceProvider;
use App\Providers\DashboardDataServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\LicensingServiceProvider;
use App\Providers\MetricsServiceProvider;
use App\Providers\MonitoringServiceProvider;
use App\Providers\OpsServiceProvider;
use App\Providers\SearchServiceProvider;
use App\Providers\SiteServiceProvider;
use App\Providers\SupportServiceProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    MetricsServiceProvider::class,
    LicensingServiceProvider::class,
    MonitoringServiceProvider::class,
    SupportServiceProvider::class,
    BillingServiceProvider::class,
    CommsServiceProvider::class,
    SiteServiceProvider::class,
    SearchServiceProvider::class,
    OpsServiceProvider::class,
    DashboardDataServiceProvider::class,
];
