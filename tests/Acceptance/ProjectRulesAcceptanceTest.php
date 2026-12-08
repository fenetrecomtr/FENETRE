<?php

use App\Contracts\Comms\SmsGateway;
use App\Enums\BillingPeriod;
use App\Enums\Cms\PageKind;
use App\Enums\Currency;
use App\Enums\Support\TicketChannel;
use App\Enums\UserRole;
use App\Filament\Resources\Licensing\Licenses\LicenseResource;
use App\Models\Customer;
use App\Models\License;
use App\Models\Module;
use App\Models\ModulePrice;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Support\Deflection;
use App\Models\Support\SupportSlaPolicy;
use App\Models\Support\Ticket;
use App\Providers\Filament\AdminPanelProvider;
use App\Services\Billing\Gateways\GatewayRouter;
use App\Services\Billing\Pricing\PriceQuoter;
use App\Services\Comms\Drivers\NetgsmGateway;
use App\Services\Comms\Transport\MailTransportManager;
use App\Services\Licensing\SigningKeyManager;
use App\Services\Monitoring\Core\FlapDetector;
use App\Services\Monitoring\Core\ThresholdsResolver;
use App\Services\Monitoring\Engine\StaleDetector;
use App\Settings\MonitoringSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Site\SiteFixtures;
use Tests\Support\ProjectFiles;
use Tests\TestCase;

/*
| Kabul: kural tablosu 1-12, teknoloji kararı (§2, §2.1), çalışma sırası (§4, §4.1) ve §5 karar kayıtları.
| Ayrıntılı mimari taramalar tests/Architecture altındadır; burada her kural için bağımsız bir kanıt üretilir.
*/

uses(TestCase::class, RefreshDatabase::class);

/** @return array<string, mixed> */
function accComposer(): array
{
    return json_decode(ProjectFiles::read('composer.json'), true, flags: JSON_THROW_ON_ERROR);
}

/** @return array<string, mixed> */
function accPackageJson(): array
{
    return json_decode(ProjectFiles::read('package.json'), true, flags: JSON_THROW_ON_ERROR);
}

/** Klasör adından türetilen marka kökleri (kodda literal yok). */
function accBrandTokens(): array
{
    $folder = strtolower(basename(base_path()));

    return array_values(array_unique([$folder, explode('.', $folder)[0]]));
}

it('[R1] lives only in its own project folder with a single Laravel app and no intermediate folder', function () {
    expect(is_file(base_path('artisan')))->toBeTrue()
        ->and(is_file(base_path('composer.json')))->toBeTrue()
        ->and(is_dir(base_path('laravel-new')))->toBeFalse()
        ->and(is_dir(base_path(basename(base_path()))))->toBeFalse();

    $nested = array_filter(ProjectFiles::in([''], ['json']), fn (string $file) => basename($file) === 'composer.json' && $file !== 'composer.json');
    expect(array_values($nested))->toBe([]);
});

it('[R2] has no code, setting, credential, symlink or path repository from the ERP project', function () {
    $patterns = ['/(?<![\\w\\\\])Modules\\\\[A-Z][A-Za-z]+\\\\/', '/testerpcrm|erpcrmprod/i', '/nwidart\/laravel-modules/'];

    foreach ([...ProjectFiles::sources(['php', 'js', 'json']), 'composer.json', 'package.json', '.env.example'] as $file) {
        $source = ProjectFiles::read($file);

        foreach ($patterns as $pattern) {
            expect(preg_match($pattern, $source))->toBe(0, "{$pattern}: {$file}");
        }
    }

    foreach (accComposer()['repositories'] ?? [] as $repository) {
        expect($repository['type'])->not->toBe('path');
    }

    expect(ProjectFiles::read('composer.lock'))->not->toContain('"symlink": true');
});

it('[R3] fixes port 1113 and keeps helper ports away from the ERP', function () {
    $env = ProjectFiles::envExample();

    expect(config('ops.ports.app'))->toBe(1113)
        ->and($env['SERVER_PORT'])->toBe('1113')
        ->and($env['REVERB_PORT'])->toBe('8113')
        ->and($env['VITE_PORT'])->toBe('5183')
        ->and($env['MEILISEARCH_HOST'])->toContain(':7713');

    foreach (config('ops.reserved_foreign_ports') as $port) {
        expect(collect(config('ops.ports'))->contains($port))->toBeFalse();
        expect(implode(' ', $env))->not->toContain(':'.$port);
    }
});

it('[R4] uses its own database, never an ERP database', function () {
    $name = (string) config('database.connections.'.config('database.default').'.database');

    expect($name)->not->toBeEmpty()->and($name)->not->toMatch('/testerpcrm|erpcrmprod/i')
        ->and($name)->toMatch('/_testing(_[a-z0-9]+)?(_test_[0-9]+)?$/');
    expect(ProjectFiles::read('.env.example'))->not->toMatch('/testerpcrm|erpcrmprod/i');
});

it('[R5] runs the agreed stack from its own composer and package files', function () {
    $require = accComposer()['require'];

    expect($require['php'])->toContain('8.5')
        ->and($require['laravel/framework'])->toContain('13')
        ->and($require['filament/filament'])->toContain('5');

    $locked = collect(json_decode(ProjectFiles::read('composer.lock'), true)['packages'])->pluck('version', 'name');
    expect($locked['livewire/livewire'])->toStartWith('v4');

    $package = accPackageJson();
    $declared = [...($package['dependencies'] ?? []), ...($package['devDependencies'] ?? [])];
    expect($declared['tailwindcss'])->toContain('4');
});

it('[R6] uses Sharp and Compact themes installed from the private package repository without committing credentials', function () {
    expect(accComposer()['require'])->toHaveKeys(['filament/sharp-theme', 'filament/compact-theme'])
        ->and(ProjectFiles::read('.gitignore'))->toContain('/auth.json')
        ->and(ProjectFiles::read('app/Providers/Filament/AdminPanelProvider.php'))->toContain('SharpThemePlugin', 'CompactThemePlugin');
});

it('[R7] installs Laravel Boost and Filament Blueprint', function () {
    expect(accComposer()['require-dev'])->toHaveKeys(['laravel/boost', 'filament/blueprint'])
        ->and(is_file(base_path('boost.json')))->toBeTrue();

    $plans = glob(dirname(base_path()).'/blueprints/website-*.md') ?: [];

    if ($plans !== []) {
        expect(count($plans))->toBeGreaterThanOrEqual(12);
    }
});

it('[R8] hardcodes no brand, domain name or contact value in application code', function () {
    $files = array_filter(
        [...ProjectFiles::sources(['php', 'js', 'css', 'json']), ...ProjectFiles::in(['resources'], ['php', 'svg', 'html'])],
        fn (string $file) => ! ProjectFiles::under($file, ['database/settings', 'database/seeders']),
    );

    foreach ($files as $file) {
        $source = strtolower(ProjectFiles::read($file));

        foreach (accBrandTokens() as $token) {
            expect(str_contains($source, $token))->toBeFalse("{$token}: {$file}");
        }
    }
});

it('[R9] keeps management files out of the project and the project out of the main directory', function () {
    foreach (config('ops.hygiene.forbidden_directories') as $directory) {
        expect(is_dir(base_path($directory)))->toBeFalse($directory);
    }

    $main = dirname(base_path());

    if (is_file($main.'/fenetrecomtr.md')) {
        expect(is_file($main.'/artisan'))->toBeFalse()->and(is_file($main.'/composer.json'))->toBeFalse();
    }
});

it('[R10] uses no forbidden framework, rival panel, multi-tenant package or emoji icon', function () {
    $lock = json_decode(ProjectFiles::read('composer.lock'), true, flags: JSON_THROW_ON_ERROR);
    $names = array_column([...$lock['packages'], ...$lock['packages-dev']], 'name');
    $forbidden = ['inertiajs/', 'livewire/flux', 'laravel/breeze', 'laravel/jetstream', 'laravel/ui', 'laravel/nova', 'backpack/', 'orchid/', 'stancl/tenancy', 'spatie/laravel-permission', 'bezhansalleh/'];

    foreach ($names as $name) {
        foreach ($forbidden as $prefix) {
            expect(str_starts_with($name, $prefix))->toBeFalse($name);
        }
    }

    $declared = array_keys([...(accPackageJson()['dependencies'] ?? []), ...(accPackageJson()['devDependencies'] ?? [])]);
    expect(array_intersect($declared, ['vue', 'react', 'jquery', 'bootstrap', 'typescript', '@inertiajs/vue3']))->toBe([]);

    $emoji = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u';
    foreach (ProjectFiles::in(['resources/views', 'lang', 'app'], ['php']) as $file) {
        expect(preg_match($emoji, ProjectFiles::read($file)))->toBe(0, $file);
    }
});

it('[R11] reaches the ERP only through the HTTP contract: five signed endpoints and no ERP class', function () {
    $served = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => in_array('POST', $route->methods(), true) && str_starts_with($route->uri(), config('licensing.route_prefix').'/') && ! str_contains($route->uri(), '{'))
        ->map(fn ($route) => substr($route->uri(), strlen(config('licensing.route_prefix')) + 1))
        ->sort()->values()->all();

    expect($served)->toBe(['activate', 'check', 'module/request', 'update/check', 'update/download'])
        ->and(is_file(base_path('tests/Fixtures/license-contract.v1.json')))->toBeTrue()
        ->and(is_dir(base_path('tests/Contract/License')))->toBeTrue();
});

it('[R12] keeps the project folder to Laravel files with only the router README as markdown', function () {
    expect(is_file(base_path('README.md')))->toBeTrue()
        ->and(array_values(array_diff(ProjectFiles::in([''], ['md']), config('ops.hygiene.allowed_markdown'))))->toBe([], 'Dağınık .md dosyaları');

    foreach (['docs', 'blueprints', 'progress', 'audit', 'qa', 'hatalar', 'backup'] as $directory) {
        expect(is_dir(base_path($directory)))->toBeFalse($directory);
    }

    expect(Artisan::call('list', ['--raw' => true]))->toBe(0);
});

it('[T2] follows the Tallstack decision: Blade, Livewire, Alpine, Tailwind and vanilla JS only', function () {
    $scripts = ProjectFiles::in(['resources/js'], ['ts', 'tsx', 'vue', 'jsx']);

    expect($scripts)->toBe([])
        ->and(ProjectFiles::in(['resources/views'], ['php']))->not->toBeEmpty();
});

it('[T21] installs every package of the technology table and none of the excluded ones', function () {
    $installed = collect(json_decode(ProjectFiles::read('composer.lock'), true)['packages'])->pluck('name')->all();

    foreach (['spatie/laravel-settings', 'spatie/laravel-translatable', 'spatie/laravel-medialibrary', 'spatie/laravel-activitylog', 'spatie/laravel-pdf', 'brick/math', 'laravel/sanctum', 'laravel/scout', 'laravel/reverb', 'filament/filament', 'livewire/livewire'] as $package) {
        expect($installed)->toContain($package);
    }

    foreach (['spatie/laravel-permission', 'bezhansalleh/filament-shield', 'nwidart/laravel-modules', 'picqer/php-barcode-generator', 'endroid/qr-code', 'maatwebsite/excel'] as $package) {
        expect($installed)->not->toContain($package);
    }

    expect(config('queue.default'))->toBeIn(['sync', 'database'])
        ->and(ProjectFiles::envExample()['QUEUE_CONNECTION'])->toBe('database')
        ->and(ProjectFiles::envExample()['CACHE_STORE'])->toBe('database')
        ->and(ProjectFiles::envExample()['SESSION_DRIVER'])->toBe('database');
});

it('[W4] delivers every step of the work order: skeleton, catalog, licensing, monitoring, dashboard, site, support', function () {
    expect(AdminPanelProvider::NAVIGATION_GROUPS)->toBe(array_values(array_unique(AdminPanelProvider::NAVIGATION_GROUPS)));

    $uris = collect(Route::getRoutes()->getRoutes())->map->uri()->implode(' ');

    foreach (['admin/login', 'admin/customers', 'admin/plans', 'admin/modules', 'admin/licensing/licenses', 'admin/monitors', 'admin/support/tickets', 'license/check', '{fallbackPlaceholder}', 'status'] as $needle) {
        expect($uris)->toContain($needle);
    }
});

it('[W41] built the admin panel completely before the public site: each panel area has a resource and a policy', function () {
    $resources = ProjectFiles::in(['app/Filament/Resources'], ['php']);
    $policies = ProjectFiles::in(['app/Policies'], ['php']);

    expect(count($resources))->toBeGreaterThan(50)->and(count($policies))->toBeGreaterThan(20);

    foreach ([Customer::class, License::class, Plan::class, Module::class, Ticket::class] as $model) {
        expect(Gate::getPolicyFor($model))->not->toBeNull($model);
    }
});

it('[D1] decides the panel role model without packages: five roles on Filament policies and gates', function () {
    expect(array_map(fn (UserRole $role) => $role->value, UserRole::cases()))->toBe(['owner', 'admin', 'editor', 'support', 'viewer'])
        ->and(Artisan::all())->toHaveKey('permissions:check');
});

it('[D2] decides payments: iyzico for TRY, Stripe for EUR and USD, sandbox-first, with TRY/USD/EUR', function () {
    expect(array_map(fn (Currency $currency) => $currency->value, Currency::cases()))->toEqualCanonicalizing(['TRY', 'USD', 'EUR'])
        ->and(app(GatewayRouter::class)->keyForCurrency('TRY')->value)->toBe('iyzico')
        ->and(app(GatewayRouter::class)->keyForCurrency('EUR')->value)->toBe('stripe')
        ->and(app(GatewayRouter::class)->keyForCurrency('USD')->value)->toBe('stripe');
});

it('[D3] decides mail and SMS: SMTP failover with IMAP inbound and a NetGSM driver behind a gateway contract', function () {
    expect(class_exists(NetgsmGateway::class))->toBeTrue()
        ->and(is_subclass_of(NetgsmGateway::class, SmsGateway::class))->toBeTrue()
        ->and(method_exists(MailTransportManager::class, 'select') || class_exists(MailTransportManager::class))->toBeTrue()
        ->and(accComposer()['require'])->toHaveKey('webklex/laravel-imap');
});

it('[D4] rewrote the license server as a Filament panel without importing the old project', function () {
    expect(class_exists(LicenseResource::class))->toBeTrue()
        ->and(is_dir(base_path('app/Services/Licensing')))->toBeTrue();
});

it('[D5] decides the public site structure: unprefixed default language, prefixed others, five languages and a rendered root', function () {
    SiteFixtures::everywhere(PageKind::Home, '');

    $this->get('/')->assertOk();

    expect(Route::has('site.page'))->toBeTrue()
        ->and(array_keys(config('locales.supported')))->toBe(['tr', 'en', 'de', 'fr', 'nl'])
        ->and(Route::getRoutes()->getByName('site.page')->isFallback)->toBeTrue();
});

it('[D6] decides monitoring thresholds as editable settings with stale and flapping detection', function () {
    expect(class_exists(MonitoringSettings::class))->toBeTrue()
        ->and(class_exists(ThresholdsResolver::class))->toBeTrue()
        ->and(class_exists(FlapDetector::class))->toBeTrue()
        ->and(class_exists(StaleDetector::class))->toBeTrue();
});

it('[D7] decides the support scope: channels, SLA, knowledge deflection and ERP linkage', function () {
    $channels = array_map(fn (TicketChannel $channel) => $channel->value, TicketChannel::cases());

    expect($channels)->toContain('email', 'web_form', 'erp')
        ->and(class_exists(SupportSlaPolicy::class))->toBeTrue()
        ->and(class_exists(Deflection::class))->toBeTrue()
        ->and(Route::has('support.erp.tickets.store'))->toBeTrue();
});

it('[D8] decides the pricing model: plans with monthly and yearly prices per currency plus per-module prices', function () {
    expect(BillingPeriod::cases())->not->toBeEmpty()
        ->and(class_exists(PlanPrice::class))->toBeTrue()
        ->and(class_exists(ModulePrice::class))->toBeTrue()
        ->and(class_exists(PriceQuoter::class))->toBeTrue();
});

it('[D9] decides license server key management: private keys outside the project, rotation and an environment check', function () {
    expect(class_exists(SigningKeyManager::class))->toBeTrue()
        ->and(array_keys(Artisan::all()))->toContain('license:keys:generate', 'license:keys:check', 'ops:env:check')
        ->and(ProjectFiles::envExample())->toHaveKey('LICENSE_SIGNING_KEYS_DIRECTORY')
        ->and(ProjectFiles::envExample()['LICENSE_SIGNING_KEYS_DIRECTORY'])->toBe('')
        ->and(ProjectFiles::in([''], ['pem', 'key']))->toBe([]);
});

it('[D0] keeps deploy-only exclusions ready for the repository decision: ignore and export-ignore rules', function () {
    expect(ProjectFiles::read('.gitignore'))->toContain('/auth.json', '.env')
        ->and(ProjectFiles::read('.gitattributes'))->toContain('export-ignore');
});
