<?php

use App\Contracts\Dashboard\CustomerMetrics;
use App\Contracts\Dashboard\LicenseMetrics;
use App\Contracts\Dashboard\ModuleRequestMetrics;
use App\Contracts\Dashboard\MonitoringMetrics;
use App\Contracts\Dashboard\RenewalMetrics;
use App\Contracts\Dashboard\RevenueMetrics;
use App\Contracts\Dashboard\SecurityMetrics;
use App\Contracts\Dashboard\SupportMetrics;
use App\Filament\Widgets\Dashboard\CustomerSummary;
use App\Filament\Widgets\Dashboard\ExpiringLicenses;
use App\Filament\Widgets\Dashboard\InstallationHealth;
use App\Filament\Widgets\Dashboard\ModuleRequests;
use App\Filament\Widgets\Dashboard\NewCustomers;
use App\Filament\Widgets\Dashboard\PaymentFailures;
use App\Filament\Widgets\Dashboard\RevenueSummary;
use App\Filament\Widgets\Dashboard\SecurityAdvisorWidget;
use App\Filament\Widgets\Dashboard\Support\WidgetState;
use App\Filament\Widgets\Dashboard\SupportSummary;
use App\Filament\Widgets\Dashboard\UpcomingRenewals;
use App\Models\User;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\MonitoringSnapshot;
use App\Support\Dashboard\Rows\CustomerRow;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

/** Sözleşmenin TÜM metotlarının verilen sonucu döndürdüğü sahte kaynağı bağlar. */
function dashFake(string $contract, MetricResult $result): void
{
    $mock = Mockery::mock($contract);

    foreach ((new ReflectionClass($contract))->getMethods() as $method) {
        $mock->shouldReceive($method->getName())->andReturn($result);
    }

    app()->instance($contract, $mock);
}

dataset('dashboard widgets', [
    'customer summary' => [CustomerSummary::class, [CustomerMetrics::class]],
    'support summary' => [SupportSummary::class, [SupportMetrics::class]],
    'revenue summary' => [RevenueSummary::class, [RevenueMetrics::class]],
    'expiring licenses' => [ExpiringLicenses::class, [LicenseMetrics::class]],
    'upcoming renewals' => [UpcomingRenewals::class, [RenewalMetrics::class]],
    'payment failures' => [PaymentFailures::class, [RevenueMetrics::class]],
    'module requests' => [ModuleRequests::class, [ModuleRequestMetrics::class]],
    'new customers' => [NewCustomers::class, [CustomerMetrics::class]],
]);

beforeEach(fn () => $this->actingAs(User::factory()->owner()->create()));

it('shows an explicit error state, never a zero, when the data source is unavailable', function (string $widget, array $contracts) {
    array_map(fn (string $contract) => dashFake($contract, MetricResult::unavailable()), $contracts);

    Livewire::test($widget)->assertSee(__('dashboard_widgets.state.error'), false)->assertOk();
})->with('dashboard widgets');

it('shows an empty state when the source has no records', function (string $widget, array $contracts) {
    array_map(fn (string $contract) => dashFake($contract, MetricResult::empty()), $contracts);

    Livewire::test($widget)->assertDontSee(__('dashboard_widgets.state.error'), false)->assertOk();
})->with('dashboard widgets');

it('names the empty state of every table widget', function (string $widget, string $contract, string $emptyKey) {
    dashFake($contract, MetricResult::empty());

    Livewire::test($widget)->assertSee(__($emptyKey))->assertDontSee(__('dashboard_widgets.state.error'), false);
})->with([
    'expiring licenses' => [ExpiringLicenses::class, LicenseMetrics::class, 'dashboard_widgets.expiring.empty'],
    'upcoming renewals' => [UpcomingRenewals::class, RenewalMetrics::class, 'dashboard_widgets.renewals.empty'],
    'payment failures' => [PaymentFailures::class, RevenueMetrics::class, 'dashboard_widgets.failures.empty'],
    'module requests' => [ModuleRequests::class, ModuleRequestMetrics::class, 'dashboard_widgets.module_requests.empty'],
    'new customers' => [NewCustomers::class, CustomerMetrics::class, 'dashboard_widgets.new_customers.empty'],
]);

it('renders real values in the stat widgets', function () {
    dashFake(CustomerMetrics::class, MetricResult::value(42));
    dashFake(SupportMetrics::class, MetricResult::value(7));

    Livewire::test(CustomerSummary::class)->assertSee('42')->assertSee(__('dashboard_widgets.customers.total'));
    Livewire::test(SupportSummary::class)->assertSee('7')->assertSee(__('dashboard_widgets.support.sla_risk'));
});

it('lists rows in a table widget and escapes names', function () {
    dashFake(CustomerMetrics::class, MetricResult::value([
        new CustomerRow('01ARZ3NDEKTSV4RRFFQ69G5FAV', '<b>Kalin</b> Firma', 'organization', CarbonImmutable::now()),
    ]));

    Livewire::test(NewCustomers::class)
        ->assertSee('Kalin')
        ->assertDontSeeHtml('<b>Kalin</b>');
});

it('marks a metric as stale once it is older than the freshness window', function () {
    CarbonImmutable::setTestNow(now()->subMinutes(30));
    $old = MetricResult::value(5);
    CarbonImmutable::setTestNow();

    expect(WidgetState::of($old))->toBe(WidgetState::Stale)
        ->and(WidgetState::of(MetricResult::value(5)))->toBe(WidgetState::Ready)
        ->and(WidgetState::of(MetricResult::empty()))->toBe(WidgetState::Empty)
        ->and(WidgetState::of(MetricResult::unavailable()))->toBe(WidgetState::Error);
});

it('renders the installation health cells and an empty fleet', function () {
    $filled = Mockery::mock(MonitoringMetrics::class);
    $filled->shouldReceive('snapshot')->andReturn(MetricResult::value(new MonitoringSnapshot(10, 6, 2, 1, 1, 0)));
    $filled->shouldReceive('staleHeartbeatCount')->andReturn(MetricResult::value(0));
    app()->instance(MonitoringMetrics::class, $filled);
    Livewire::test(InstallationHealth::class)->assertSeeHtml('data-status="total"')->assertSee('10');

    dashFake(MonitoringMetrics::class, MetricResult::empty());
    Livewire::test(InstallationHealth::class)->assertSee(__('dashboard_widgets.installations.empty'));

    dashFake(MonitoringMetrics::class, MetricResult::unavailable());
    Livewire::test(InstallationHealth::class)->assertSee(__('dashboard_widgets.state.error_description'));
});

it('renders the security advisor in its clear and error states', function () {
    dashFake(SecurityMetrics::class, MetricResult::value([]));
    Livewire::test(SecurityAdvisorWidget::class)->assertSee(__('dashboard_widgets.security.all_clear'));

    dashFake(SecurityMetrics::class, MetricResult::unavailable());
    Livewire::test(SecurityAdvisorWidget::class)->assertSee(__('dashboard_widgets.state.error_description'));
});

it('does not render a widget to a role without its permission and runs no metric query', function () {
    $this->actingAs(User::factory()->editor()->create());

    expect(SupportSummary::canView())->toBeFalse()
        ->and(InstallationHealth::canView())->toBeFalse()
        ->and(CustomerSummary::canView())->toBeTrue();

    $mock = Mockery::mock(SupportMetrics::class);
    $mock->shouldNotReceive('openCount');
    app()->instance(SupportMetrics::class, $mock);

    // Yetkisiz rolde bileşen çizilmeden 403 alır; ölçüm kaynağına hiç dokunulmaz (`shouldNotReceive`).
    Livewire::test(SupportSummary::class)->assertForbidden();
});
