<?php

use App\Contracts\Dashboard\CustomerMetrics;
use App\Contracts\Dashboard\LicenseMetrics;
use App\Contracts\Dashboard\MonitoringMetrics;
use App\Contracts\Dashboard\RevenueMetrics;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Modules\ModuleResource;
use App\Filament\Resources\Plans\PlanResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Customer;
use App\Models\TranslationOverride;
use App\Models\User;
use App\Providers\Filament\AdminPanelProvider;
use App\Support\Dashboard\Sources\EloquentCustomerMetrics;
use App\Support\Dashboard\Sources\EloquentLicenseMetrics;
use App\Support\Dashboard\Sources\EloquentMonitoringMetrics;
use App\Support\Dashboard\Sources\EloquentRevenueMetrics;
use App\Support\Lang\OverrideStore;
use Filament\Facades\Filament;
use Spatie\Activitylog\Models\Activity;

it('registers a record activity tab on customers, plans, modules and users', function (string $resource) {
    $tabs = collect($resource::getRelations())->map(fn (string $manager): string => class_basename($manager));

    expect($tabs)->toContain('ActivitiesRelationManager');
})->with([CustomerResource::class, PlanResource::class, ModuleResource::class, UserResource::class]);

it('shows a record activity tab to owners through the resource page', function () {
    $this->actingAs(User::factory()->owner()->create());
    Filament::setCurrentPanel('admin');
    $customer = Customer::create(['type' => 'organization', 'name' => 'Örnek A.Ş.', 'locale' => 'tr']);

    expect(ActivitiesRelationManager::canViewForRecord($customer, ViewCustomer::class))->toBeTrue();

    $this->get(CustomerResource::getUrl('view', ['record' => $customer]))
        ->assertOk()
        ->assertSee(__('activity.plural'));
});

it('logs a translation revert through the model so it reaches the activity log', function () {
    $store = app(OverrideStore::class);
    $store->put('en', 'settings', 'general.title', 'Custom Title');

    Activity::query()->delete();
    $store->forgetKey('settings', 'general.title');

    expect(TranslationOverride::count())->toBe(0)
        ->and(Activity::query()->where('log_name', 'translations')->where('description', 'deleted')->count())->toBe(1);
});

it('translates the framework mail footer in every locale', function (string $locale, string $closing, string $rights) {
    app()->setLocale($locale);

    expect(__('Regards,'))->toBe($closing)
        ->and(__('All rights reserved.'))->toBe($rights);
})->with([
    ['tr', 'Saygılarımızla,', 'Tüm hakları saklıdır.'],
    ['en', 'Regards,', 'All rights reserved.'],
    ['de', 'Mit freundlichen Grüßen,', 'Alle Rechte vorbehalten.'],
    ['fr', 'Cordialement,', 'Tous droits réservés.'],
    ['nl', 'Met vriendelijke groet,', 'Alle rechten voorbehouden.'],
]);

it('uses the single word "Parola" for passwords in Turkish package strings', function () {
    app()->setLocale('tr');

    expect(__('filament-panels::auth/pages/login.form.password.label'))->toBe('Parola')
        ->and(__('filament-panels::resources/pages/create-record.title', ['label' => 'Kullanıcı']))->toBe('Kullanıcı Oluştur')
        ->and(__('filament-panels::resources/pages/list-records.tabs.label'))->not->toStartWith('filament-panels::');
});

it('capitalizes the first word of Turkish validation messages', function () {
    app()->setLocale('tr');

    $message = validator(['x' => ''], ['x' => 'required'], [], ['x' => 'parola'])->errors()->first('x');

    expect($message)->toStartWith('Parola');
});

it('keeps the navigation group order as one list with a label for each group', function () {
    foreach (AdminPanelProvider::NAVIGATION_GROUPS as $group) {
        foreach (['tr', 'en', 'de', 'fr', 'nl'] as $locale) {
            expect(trans("navigation.{$group}", [], $locale))->not->toBe("navigation.{$group}");
        }
    }
});

it('binds each dashboard metric contract to its Eloquent source', function () {
    expect(app(CustomerMetrics::class))->toBeInstanceOf(EloquentCustomerMetrics::class)
        ->and(app(LicenseMetrics::class))->toBeInstanceOf(EloquentLicenseMetrics::class)
        ->and(app(MonitoringMetrics::class))->toBeInstanceOf(EloquentMonitoringMetrics::class)
        ->and(app(RevenueMetrics::class))->toBeInstanceOf(EloquentRevenueMetrics::class);
});

it('passes the permission catalog check command', function () {
    $this->artisan('permissions:check')->assertSuccessful();
});
