<?php

use App\Contracts\Dashboard\LicenseMetrics;
use App\Filament\Widgets\Licensing\LicenseOverviewWidget;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\User;
use App\Support\Dashboard\MetricResult;
use Livewire\Livewire;

it('is visible only to roles that may view licenses and is not auto-registered on the dashboard', function () {
    test()->actingAs(User::factory()->admin()->create());
    expect(LicenseOverviewWidget::canView())->toBeTrue();

    test()->actingAs(User::factory()->editor()->create());
    expect(LicenseOverviewWidget::canView())->toBeFalse()
        ->and(LicenseOverviewWidget::isDiscovered())->toBeFalse();
});

it('shows real license and binding numbers, and a dash when no source exists', function () {
    test()->actingAs(User::factory()->admin()->create());
    License::factory()->count(2)->create();
    LicenseActivation::factory()->create();

    Livewire::test(LicenseOverviewWidget::class)
        ->assertSeeInOrder([__('license_panel.widget.active'), '2', __('license_panel.widget.bindings'), '1']);

    // Kaynak okunamazsa sıfır değil tire gösterilir.
    $unavailable = Mockery::mock(LicenseMetrics::class);

    foreach ((new ReflectionClass(LicenseMetrics::class))->getMethods() as $method) {
        $unavailable->shouldReceive($method->getName())->andReturn(MetricResult::unavailable());
    }

    app()->instance(LicenseMetrics::class, $unavailable);

    Livewire::test(LicenseOverviewWidget::class)->assertSee('—');
});
