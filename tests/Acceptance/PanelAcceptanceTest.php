<?php

use App\Contracts\Dashboard\CustomerMetrics;
use App\Contracts\Dashboard\LicenseMetrics;
use App\Contracts\Dashboard\MonitoringMetrics;
use App\Contracts\Dashboard\RevenueMetrics;
use App\Contracts\Dashboard\SupportMetrics;
use App\Filament\Pages\Billing\ManageBillingSettings;
use App\Filament\Pages\Cms\ManageSiteSettings;
use App\Filament\Pages\Comms\ManageCommsSettings;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ManageGeneralSettings;
use App\Filament\Pages\ManageGeoFiles;
use App\Filament\Pages\ManagePwaSettings;
use App\Filament\Pages\ManageSeoSettings;
use App\Filament\Pages\Monitoring\ManageMonitoringSettings;
use App\Filament\Pages\TranslationManager;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Livewire\Search\CommandPalette;
use App\Models\Customer;
use App\Models\SavedFilter;
use App\Models\TranslationOverride;
use App\Models\User;
use App\Providers\Filament\AdminPanelProvider;
use App\Services\Dashboard\DashboardWidgetRegistry;
use App\Services\Search\Panel\PanelSearch;
use App\Services\Search\Panel\SearchQuery;
use App\Settings\GeneralSettings;
use App\Support\Dashboard\Sources\EloquentCustomerMetrics;
use App\Support\Shortcuts\ShortcutAction;
use App\Support\Shortcuts\ShortcutRegistry;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Tests\Support\ProjectFiles;
use Tests\TestCase;

/*
| Kabul: yönetim paneli (fenetrecomtr.md §3.1, §3.2, §3.9, §3.12, §10.5 panel, §10.7-§10.11).
*/

uses(TestCase::class, RefreshDatabase::class);

afterEach(fn () => ShortcutRegistry::flush());

/** Panel bağlamında sahip rolüyle oturum açar. */
function accPanelOwner(): User
{
    $user = User::factory()->owner()->create();
    test()->actingAs($user);
    Filament::setCurrentPanel('admin');

    return $user;
}

it('[DB1] opens the dashboard with registered widgets fed by real data sources', function () {
    accPanelOwner();

    $this->get('/admin')->assertOk();
    Livewire::test(Dashboard::class)->assertOk();

    expect(count(DashboardWidgetRegistry::all()))->toBeGreaterThanOrEqual(8);

    foreach ([CustomerMetrics::class, LicenseMetrics::class, MonitoringMetrics::class, RevenueMetrics::class, SupportMetrics::class] as $contract) {
        expect(class_basename(app($contract)))->toStartWith('Eloquent');
    }

    // Gerçek veri: yeni müşteri sayaca yansır ("veri yok" değil).
    Customer::create(['type' => 'organization', 'name' => 'Dash Org', 'locale' => 'en']);
    $total = app(CustomerMetrics::class)->total();
    expect(app(CustomerMetrics::class))->toBeInstanceOf(EloquentCustomerMetrics::class)->and($total->value)->toBe(1);
});

it('[CU] manages customers with membership details, 360 tabs and a creation wizard', function () {
    accPanelOwner();

    Livewire::test(CreateCustomer::class)
        ->fillForm(['type' => 'organization', 'name' => 'Member Org', 'email' => 'member@example.com', 'locale' => 'en'])
        ->call('create')
        ->assertHasNoFormErrors();

    $customer = Customer::query()->where('email', 'member@example.com')->sole();
    expect($customer->public_id)->toHaveLength(26);
    $this->get(CustomerResource::getUrl('view', ['record' => $customer]))->assertOk();

    $tabs = collect(CustomerResource::getRelations())->map(fn (string $class) => class_basename($class))->implode(',');
    foreach (['Contacts', 'Installations', 'Licenses', 'Billing', 'Support', 'Monitoring'] as $tab) {
        expect($tabs)->toContain($tab);
    }
});

it('[ST] offers site, SEO, PWA, billing, communications and monitoring settings pages', function () {
    accPanelOwner();

    foreach ([ManageGeneralSettings::class, ManageSiteSettings::class, ManageSeoSettings::class, ManageGeoFiles::class, ManagePwaSettings::class, ManageBillingSettings::class, ManageCommsSettings::class, ManageMonitoringSettings::class] as $page) {
        expect($page::canAccess())->toBeTrue();
        Livewire::test($page)->assertOk();
    }
});

it('[TH] runs on Filament with Sharp and Compact themes in the required CSS order and a single icon set', function () {
    $composer = json_decode(ProjectFiles::read('composer.json'), true, flags: JSON_THROW_ON_ERROR);
    expect($composer['require'])->toHaveKeys(['filament/filament', 'filament/sharp-theme', 'filament/compact-theme']);

    $css = ProjectFiles::read('resources/css/filament/admin/theme.css');
    $order = array_map(fn (string $needle) => strpos($css, $needle), ['compact-theme/resources/css/layers.css', 'filament/filament/resources/css/theme.css', 'sharp-theme/resources/css/theme.css', 'compact-theme/resources/css/theme.css']);
    expect($order)->each->not->toBeFalse()->and($order)->toBe(collect($order)->sort()->values()->all());

    $provider = ProjectFiles::read('app/Providers/Filament/AdminPanelProvider.php');
    expect($provider)->toContain('SharpThemePlugin::make()', 'CompactThemePlugin::make()', 'viteTheme(')
        ->and(ProjectFiles::read('package.json'))->not->toContain('material-symbols');
    expect(AdminPanelProvider::NAVIGATION_GROUPS)->toHaveCount(11);
});

it('[PA] keeps the panel installable as an app with manifest, service worker and offline page', function () {
    $manifest = $this->get(route('pwa.admin.manifest'))->assertOk()->json();

    expect($manifest['display'])->toBe('standalone')
        ->and(collect($manifest['icons'])->pluck('sizes'))->toContain('192x192', '512x512');
    $this->get(route('pwa.admin.sw'))->assertOk()->assertHeader('Content-Type', 'text/javascript; charset=UTF-8');
    $this->get(route('pwa.offline'))->assertOk();
});

it('[K1] searches records instantly through the command palette and binds Ctrl/Cmd+K', function () {
    $user = accPanelOwner();
    Customer::create(['type' => 'organization', 'name' => 'Palette Findable Org', 'locale' => 'en']);

    $titles = collect(app(PanelSearch::class)->search($user, SearchQuery::parse('Findable'), 10)->groups)->flatten()->map(fn ($hit) => $hit->title)->all();
    expect($titles)->toContain('Palette Findable Org');

    Livewire::test(CommandPalette::class)->assertOk();

    // İstemci kısayolu: hem Ctrl hem Cmd (meta) tuşu.
    expect(ProjectFiles::read('resources/js/panel/modules/search.js'))->toContain('ctrlKey || event.metaKey')->toContain("toLowerCase() === 'k'");
});

it('[K2] ships a consistent shortcut set with a help dialog on the question mark key', function () {
    accPanelOwner();

    $shortcuts = ShortcutRegistry::all();
    $help = $shortcuts->first(fn ($shortcut) => $shortcut->action === ShortcutAction::OpenHelp);

    expect($help)->not->toBeNull()->and($help->keys)->toBe(['?'])
        ->and($shortcuts->count())->toBeGreaterThanOrEqual(10)
        ->and($shortcuts->map(fn ($shortcut) => $shortcut->sequence())->duplicates()->all())->toBe([])
        ->and(ProjectFiles::read('resources/views/filament/shortcuts/help.blade.php'))->not->toBeEmpty();
});

it('[F1] filters customers with several conditions, date ranges, indicators and saved filter sets', function () {
    $user = accPanelOwner();
    $acme = Customer::create(['type' => 'organization', 'name' => 'Acme', 'locale' => 'tr', 'country_code' => 'TR', 'status' => 'active']);
    $ayse = Customer::create(['type' => 'individual', 'name' => 'Ayse', 'locale' => 'de', 'country_code' => 'DE', 'status' => 'passive']);

    Livewire::test(ListCustomers::class)
        ->set('tableFilters', ['type' => ['values' => ['organization']], 'status' => ['values' => ['active']]])
        ->assertCanSeeTableRecords([$acme])
        ->assertCanNotSeeTableRecords([$ayse]);

    Livewire::test(ListCustomers::class)
        ->set('tableFilters', ['type' => ['values' => ['individual']]])
        ->callAction('saveFilter', ['name' => 'Persons']);

    $saved = SavedFilter::query()->sole();
    expect($saved->user_id)->toBe($user->id);

    Livewire::test(ListCustomers::class)
        ->callAction('applySavedFilter', ['filter' => $saved->public_id])
        ->assertCanSeeTableRecords([$ayse])
        ->assertCanNotSeeTableRecords([$acme]);

    // Tarih aralığı süzgeci tanımlıdır.
    expect(ProjectFiles::read('app/Filament/Resources/Customers/Filters/CustomerFilters.php'))->toContain('created_at')->toContain('DatePicker');
});

it('[TR1] manages translations from the dashboard with missing audit, overrides and fallback', function () {
    accPanelOwner();

    expect(TranslationManager::canAccess())->toBeTrue()
        ->and(array_keys(config('locales.supported')))->toBe(['tr', 'en', 'de', 'fr', 'nl'])
        ->and(config('app.fallback_locale'))->toBe(config('locales.fallback'));

    Livewire::test(TranslationManager::class)
        ->searchTable('settings.general.title')
        ->assertCanSeeTableRecords(['settings|general.title'])
        ->callTableAction('edit', 'settings|general.title', ['value_tr' => 'Genel Ayarlar', 'value_en' => 'Acceptance Override'])
        ->assertHasNoTableActionErrors();

    expect(TranslationOverride::query()->where(['locale' => 'en', 'group' => 'settings', 'key' => 'general.title'])->exists())->toBeTrue();
    app()->setLocale('en');
    app('translator')->setLoaded([]);
    expect(__('settings.general.title'))->toBe('Acceptance Override');

    // Eksik denetimi komutları ve yeni dil ekleme altyapısı.
    expect(Artisan::call('lang:check'))->toBe(0)
        ->and(Artisan::call('lang:check', ['--vendor' => true]))->toBe(0)
        ->and(array_keys(Artisan::all()))->toContain('lang:add');
});

it('[B1] ships the default brand and contact information in the general settings', function () {
    $settings = app(GeneralSettings::class);
    $source = (string) @file_get_contents(base_path('../fenetrecomtr.md'));

    // Yapısal doğrulama (her zaman): alanlar dolu ve biçimleri geçerli.
    expect($settings->brand_name)->not->toBeEmpty()
        ->and($settings->site_url)->toStartWith('https://')
        ->and($settings->phone)->toMatch('/^\+\d{10,15}$/')
        ->and($settings->whatsapp)->toBe($settings->phone)
        ->and($settings->support_email)->toContain('@')
        ->and($settings->address)->not->toBeEmpty()
        ->and($settings->working_hours)->toHaveCount(7);

    // Kayıt dosyasıyla birebir (dosya varsa): §10.11 değerleri koda yazılmadan bu testte okunur.
    if (preg_match('/11\.\s+\*\*Marka bilgileri.*?:\*\*\s*([^,]+),\s*(https?:\/\/\S+?),\s*(\+[\d ]+?)\s*\(.*?\),\s*(\S+@\S+?),\s*(.+?),\s*çalışma saatleri/su', $source, $match) === 1) {
        expect($settings->brand_name)->toBe(trim($match[1]))
            ->and($settings->site_url)->toBe($match[2])
            ->and($settings->phone)->toBe(str_replace(' ', '', $match[3]))
            ->and($settings->support_email)->toBe($match[4])
            ->and($settings->address)->toBe(trim($match[5]));
    }

    $hours = collect($settings->working_hours)->keyBy('day');
    expect($hours['monday'])->toMatchArray(['opens_at' => '08:00', 'closes_at' => '18:00'])
        ->and($hours['saturday'])->toMatchArray(['opens_at' => '10:00', 'closes_at' => '18:00'])
        ->and($hours['sunday'])->toMatchArray(['is_open' => true, 'opens_at' => '10:00', 'closes_at' => '15:00']);
});
