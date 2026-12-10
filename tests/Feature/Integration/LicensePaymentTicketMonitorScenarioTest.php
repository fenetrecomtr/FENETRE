<?php

use App\Contracts\Dashboard\CustomerMetrics;
use App\Contracts\Dashboard\LicenseMetrics;
use App\Contracts\Dashboard\ModuleRequestMetrics;
use App\Contracts\Dashboard\MonitoringMetrics;
use App\Contracts\Dashboard\RevenueMetrics;
use App\Contracts\Dashboard\SupportMetrics;
use App\Enums\Comms\MessageChannel;
use App\Enums\Support\TicketStatus;
use App\Events\Monitoring\IncidentOpened;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\BillingInvoicesRelationManager;
use App\Filament\Resources\Customers\RelationManagers\BillingOrdersRelationManager;
use App\Filament\Resources\Customers\RelationManagers\InstallationsRelationManager;
use App\Filament\Resources\Customers\RelationManagers\LicensesRelationManager;
use App\Filament\Resources\Customers\RelationManagers\MonitoringStatusRelationManager;
use App\Filament\Resources\Customers\RelationManagers\SupportRelationManager;
use App\Models\Billing\Invoice;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Comms\OutboundMessage;
use App\Models\Customer;
use App\Models\License;
use App\Models\LicenseModuleRequest;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Integration\Sweeps\LicenseExpirySweep;
use App\Services\Licensing\ActivationService;
use App\Services\Licensing\RequestContext;
use App\Services\Monitoring\Engine\MonitorProvisioner;
use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\DashboardRangePreset;
use App\Support\Dashboard\MetricState;
use App\Support\Dashboard\Sources\EloquentCustomerMetrics;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

/**
 * Tek senaryo, gerçek servis ve gerçek bildirim hattıyla: müşteri -> lisans -> etkinleştirme (kurulum) -> izleme ->
 * ödeme -> destek talebi -> olay. Bildirimler, kontrol paneli ölçüleri ve müşteri 360 sekmeleri aynı veriyi göstermelidir.
 */
it('binds a real eloquent source for every dashboard contract', function () {
    foreach (glob(app_path('Contracts/Dashboard/*Metrics.php')) as $file) {
        $contract = 'App\\Contracts\\Dashboard\\'.basename($file, '.php');

        expect(app($contract))->toBeInstanceOf('App\\Support\\Dashboard\\Sources\\Eloquent'.class_basename($contract));
    }

    expect(app(CustomerMetrics::class))->toBeInstanceOf(EloquentCustomerMetrics::class);
});

it('keeps notifications, dashboard metrics and customer tabs consistent for one customer journey', function () {
    $staff = User::factory()->owner()->create();
    $this->actingAs($staff);

    // 1) Müşteri + lisans: "lisans verildi" e-postası müşteriye gider.
    $customer = Customer::query()->create(['type' => 'organization', 'name' => 'Senaryo A.Ş.', 'email' => 'owner@scenario.example.test', 'locale' => 'tr']);
    $license = License::factory()->create(['customer_id' => $customer->id, 'expires_at' => now()->addDays(5), 'max_activations' => 1]);

    // 2) Etkinleştirme: kurulum kaydı açılır, alan adı kurulumla izleyiciye taşınır.
    $activation = app(ActivationService::class)->bind($license, 'erp.scenario.example.test', new RequestContext(ip: '203.0.113.5', userAgent: 'test', requestId: 'req-1'));
    $installation = $activation->installation;
    $monitor = app(MonitorProvisioner::class)->ensureFor($installation);

    expect($installation->domain)->toBe('erp.scenario.example.test')
        ->and($monitor->installation_id)->toBe($installation->id)
        ->and($monitor->probe_enabled)->toBeTrue()
        ->and($monitor->installation->domain)->toBe($activation->domain);

    // 3) Modül talebi, ödeme, destek talebi ve izleme olayı.
    LicenseModuleRequest::factory()->create(['license_id' => $license->id]);
    $order = Order::factory()->create(['customer_id' => $customer->id]);
    $payment = Payment::factory()->succeeded()->create(['order_id' => $order->id, 'amount' => '120.0000']);
    Invoice::factory()->create(['customer_id' => $customer->id, 'number' => 'INV-S1']);

    // Ödeme senaryonun müşterisine bağlıdır (sipariş üzerinden).
    expect($payment->customer_id)->toBe($customer->id);
    Ticket::factory()->create(['customer_id' => $customer->id, 'status' => TicketStatus::Open]);
    $monitor->forceFill(['state' => 'down', 'health' => 'down', 'state_reason' => 'connection_failed', 'state_since' => now()])->saveQuietly();
    $incident = MonitoringIncident::factory()->create(['monitor_id' => $monitor->id]);
    IncidentOpened::dispatch($incident);

    // 4) Süre sonu taraması: lisansın bitmesine 5 gün kaldı.
    app(LicenseExpirySweep::class)->run(CarbonImmutable::now());
    app(LicenseExpirySweep::class)->run(CarbonImmutable::now());

    // Bildirimler: müşteri e-postaları var, tekrar taramada ikinci hatırlatma yok.
    $events = fn (string $event): int => OutboundMessage::query()->where('event', $event)->where('channel', MessageChannel::Mail)->count();

    $staffNotices = fn (string $event): int => $staff->notifications->filter(fn ($notification): bool => ($notification->data['viewData']['event'] ?? null) === $event)->count();

    expect($events('license.issued'))->toBe(1)
        ->and($events('license.activated'))->toBe(1)
        ->and($events('license.expiring'))->toBe(1)
        ->and($staffNotices('license.expiring'))->toBe(1)
        ->and($staffNotices('monitoring.incident_opened'))->toBe(1);

    // Kontrol paneli ölçüleri aynı veriyi görür.
    $range = DashboardFilter::forPreset(DashboardRangePreset::Last30Days);

    expect(app(CustomerMetrics::class)->total()->value)->toBeGreaterThanOrEqual(1)
        ->and(app(LicenseMetrics::class)->activeCount()->value)->toBeGreaterThanOrEqual(1)
        ->and(app(LicenseMetrics::class)->expiringWithin(30, 5)->state)->toBe(MetricState::Value)
        ->and(app(RevenueMetrics::class)->collected($range)->value['TRY']->amount)->toBe($payment->amount)
        ->and(app(SupportMetrics::class)->openCount()->value)->toBe(1)
        ->and(app(MonitoringMetrics::class)->snapshot()->value->down)->toBe(1)
        ->and(app(MonitoringMetrics::class)->incidents(5)->state)->toBe(MetricState::Value)
        ->and(app(ModuleRequestMetrics::class)->openCount()->value)->toBe(1);

    // Müşteri 360: her sekme aynı müşterinin kaydını gösterir.
    $tab = fn (string $manager): mixed => Livewire::test($manager, ['ownerRecord' => $customer, 'pageClass' => ViewCustomer::class]);

    $tab(LicensesRelationManager::class)->assertCanSeeTableRecords([$license]);
    $tab(InstallationsRelationManager::class)->assertCanSeeTableRecords([$installation]);
    $tab(MonitoringStatusRelationManager::class)->assertCanSeeTableRecords([$installation])->assertSee('erp.scenario.example.test');
    $tab(SupportRelationManager::class)->assertCanSeeTableRecords($customer->tickets);
    $tab(BillingInvoicesRelationManager::class)->assertCanSeeTableRecords($customer->invoices);
    $tab(BillingOrdersRelationManager::class)->assertCanSeeTableRecords($customer->orders);

    expect(InstallationMonitor::query()->where('installation_id', $installation->id)->count())->toBe(1);
});
