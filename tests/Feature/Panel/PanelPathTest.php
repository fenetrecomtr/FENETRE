<?php

use App\Auth\Permission;
use App\Filament\Pages\ManageGeneralSettings;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\Redirect;
use App\Models\Cms\SiteRoute;
use App\Models\User;
use App\Services\Panel\PanelPathManager;
use App\Services\Panel\PanelPathValidator;
use App\Settings\PanelSettings;
use App\Site\Routing\SlugGuard;
use App\Support\Panel\PanelPath;
use App\Support\Pwa\PwaSurface;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/*
| Değiştirilebilir panel adresi. Adres açılışta aynadan (`PanelPath`) okunur; "yeni adresle açılmış uygulama" testleri aynayı
| yazıp uygulamayı yeniden kurar.
*/

afterEach(function () {
    PanelPath::forgetMirror();
});

/**
 * Uygulamayı verilen panel adresiyle yeniden açar (rotalar yeni adresle kaydedilir). Ayna veritabanı adına bağlıdır;
 * paralel koşuda işçinin kendi veritabanı açılış boyunca ortama da yazılır, yoksa yeni uygulama ortak adı okur.
 */
function bootWithPanelPath(string $path): void
{
    PanelPath::writeMirror($path);

    $original = $_SERVER['DB_DATABASE'];
    $set = function (string $database): void {
        putenv("DB_DATABASE={$database}");
        $_ENV['DB_DATABASE'] = $_SERVER['DB_DATABASE'] = $database;
    };
    $set((string) config('database.connections.'.config('database.default').'.database'));

    try {
        test()->refreshApplication();
    } finally {
        $set($original);
    }
}

function changeAction(): TestAction
{
    return TestAction::make('changePanelPath')->schemaComponent('panel_path_display', 'form');
}

it('uses admin by default', function () {
    expect(PanelPath::current())->toBe('admin')
        ->and(PanelPath::relative())->toBe('/admin')
        ->and(PanelPath::isDefault())->toBeTrue()
        ->and(app(PanelSettings::class)->path)->toBe('admin')
        ->and(PanelPath::url('system'))->toBe(url('admin/system'))
        ->and(PwaSurface::panelPath())->toBe('/admin');

    $this->get('/admin/login')->assertOk();
});

it('accepts a clean lowercase slug', function (string $path) {
    expect(app(PanelPathValidator::class)->errorFor($path))->toBeNull();
})->with(['yonetim', 'control-room', 'ofis2', 'abc']);

it('rejects unsafe or colliding addresses', function (string $path) {
    expect(app(PanelPathValidator::class)->errorFor($path))->toBeString();
})->with([
    'empty' => '', 'too short' => 'ab', 'too long' => str_repeat('a', 41), 'uppercase' => 'Yonetim', 'slash' => 'a/b',
    'leading slash' => '/yonetim', 'dot' => 'panel.php', 'space' => 'my panel', 'underscore' => 'my_panel', 'non ascii' => 'yönetim',
    'leading digit' => '1panel', 'leading hyphen' => '-panel', 'double hyphen' => 'my--panel', 'trailing hyphen' => 'panel-',
    'trailing newline' => "panel\n",
    'api' => 'api', 'livewire' => 'livewire', 'livewire prefix' => 'livewire-abc', 'locale' => 'tr', 'locale de' => 'de',
    'license api' => 'license', 'blog' => 'blog', 'search' => 'search', 'build' => 'build', 'fonts' => 'fonts', 'reverb' => 'app',
    'reverb api' => 'apps', 'filament' => 'filament', 'billing' => 'billing', 'checkout' => 'checkout', 'support' => 'support',
    'status' => 'status', 'health' => 'health', 'pwa' => 'pwa', 'hooks' => 'hooks', 'account' => 'account', 'sanctum' => 'sanctum',
    'broadcasting' => 'broadcasting', 'errors' => 'errors', 'storage' => 'storage', 'csp report' => 'csp-report',
]);

it('rejects addresses used by site content', function () {
    PageTranslation::factory()->create(['slug' => 'kurumsal']);
    Redirect::factory()->create(['from_path' => 'kampanya/eski']);
    SiteRoute::query()->create(['locale' => 'en', 'path' => 'company/about', 'routable_type' => 'page', 'routable_id' => 1, 'is_current' => true]);

    foreach (['kurumsal', 'kampanya', 'company'] as $path) {
        expect(app(PanelPathValidator::class)->errorFor($path))->toBeString();
    }
});

it('changes the address, mirrors it and records the change', function () {
    $this->actingAs($owner = User::factory()->owner()->create());

    app(PanelPathManager::class)->change('yonetim');

    expect(app(PanelSettings::class)->refresh()->path)->toBe('yonetim')
        ->and(PanelPath::readMirror())->toBe('yonetim')
        // Bu süreç eski adresle açıldı: kayıtlı rotalar değişmez, bir sonraki açılış yenisini okur.
        ->and(PanelPath::current())->toBe('admin');

    $entry = Activity::query()->where('log_name', 'security')->where('event', 'panel_path_changed')->sole();

    expect($entry->properties->get('from'))->toBe('admin')
        ->and($entry->properties->get('to'))->toBe('yonetim')
        ->and($entry->causer_id)->toBe($owner->getKey())
        ->and(Activity::query()->where('log_name', 'settings')->where('event', 'updated')->exists())->toBeTrue();
});

it('refuses an invalid change without touching anything', function () {
    expect(fn () => app(PanelPathManager::class)->change('api'))->toThrow(ValidationException::class)
        ->and(app(PanelSettings::class)->refresh()->path)->toBe('admin')
        ->and(PanelPath::readMirror())->not->toBe('api');
});

it('lets the owner change the address from the settings page and redirects there', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ManageGeneralSettings::class)
        ->assertActionVisible(changeAction())
        ->callAction(changeAction(), ['new_path' => 'yonetim', 'sudo_password' => 'password'])
        ->assertHasNoFormErrors()
        ->assertRedirect(url('yonetim/manage-general-settings'));

    expect(app(PanelSettings::class)->refresh()->path)->toBe('yonetim');
});

it('shows the warning before the change', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ManageGeneralSettings::class)
        ->mountAction(changeAction())
        ->assertMountedActionModalSee(__('settings.panel_path.warning'));
});

it('requires the password and a valid address', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ManageGeneralSettings::class)
        ->callAction(changeAction(), ['new_path' => 'yonetim', 'sudo_password' => 'wrong'])
        ->assertNoRedirect();

    Livewire::test(ManageGeneralSettings::class)
        ->callAction(changeAction(), ['new_path' => 'api', 'sudo_password' => 'password'])
        ->assertHasFormErrors(['new_path']);

    expect(app(PanelSettings::class)->refresh()->path)->toBe('admin');
});

it('hides the address change from everyone but the owner', function () {
    $this->actingAs($admin = User::factory()->admin()->create());

    expect($admin->can(Permission::SettingsPanelPathManage->value))->toBeFalse()
        ->and(Permission::SettingsPanelPathManage->isCritical())->toBeTrue();

    Livewire::test(ManageGeneralSettings::class)->assertDontSee(__('settings.panel_path.section'));

    // Eylem doğrudan çağrılsa da yönetici adresi değiştiremez: ne yönlendirme olur ne ayar değişir.
    expect(fn () => Livewire::test(ManageGeneralSettings::class)
        ->callAction(changeAction(), ['new_path' => 'yonetim', 'sudo_password' => 'password']))
        ->toThrow(Exception::class, 'not found in schema');

    expect(app(PanelSettings::class)->refresh()->path)->toBe('admin');
});

it('serves the panel only under the configured address', function () {
    bootWithPanelPath('yonetim');

    expect(PanelPath::current())->toBe('yonetim')
        ->and(PanelPath::isDefault())->toBeFalse()
        ->and(route('filament.admin.auth.login', [], false))->toBe('/yonetim/login')
        ->and(PanelPath::loginUrl())->toBe(url('yonetim/login'));

    config(['ops.security_headers.csp_panel' => 'enforce']);

    $response = $this->get('/yonetim/login')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    expect($response->headers->get('Content-Security-Policy'))->toContain("'unsafe-eval'");

    $this->get('/admin/login')->assertNotFound();
    $this->get('/admin')->assertNotFound();
});

it('moves the admin app endpoints under the custom address and keeps it out of public lists', function () {
    bootWithPanelPath('zumrut-oda');

    expect(route('pwa.admin.manifest', [], false))->toBe('/zumrut-oda/pwa/manifest.webmanifest');

    $this->get('/pwa/admin/manifest.webmanifest')->assertNotFound();

    expect($this->get(route('pwa.admin.manifest'))->assertOk()->json('scope'))->toBe('/zumrut-oda');

    $this->get(route('pwa.admin.sw'))->assertOk()->assertHeader('Service-Worker-Allowed', '/zumrut-oda');

    expect($this->get('/robots.txt')->assertOk()->getContent())->not->toContain('zumrut-oda')
        ->and($this->get('/sw.js')->assertOk()->getContent())->not->toContain('zumrut-oda');
});

it('reserves the custom address and the default against site content', function () {
    bootWithPanelPath('yonetim');

    expect(app(SlugGuard::class)->isReserved('yonetim'))->toBeTrue()
        ->and(app(SlugGuard::class)->isReserved('admin'))->toBeTrue();
});

it('keeps a separate route cache file for a custom address', function () {
    $default = app()->getCachedRoutesPath();

    bootWithPanelPath('yonetim');

    expect(app()->getCachedRoutesPath())->not->toBe($default)->toEndWith('.panel-yonetim.php');

    PanelPath::forgetMirror();
    $this->refreshApplication();

    expect(app()->getCachedRoutesPath())->toBe($default);
});

it('ignores a damaged or forbidden mirror', function (string $contents) {
    file_put_contents(PanelPath::mirrorFile(), $contents);

    expect(PanelPath::resolve())->toBe('admin');
})->with(['garbage' => "<?php\n", 'reserved' => 'api', 'empty' => '']);

it('boots with the default address when the database is unreachable', function () {
    $original = config('database.default');
    config([
        'database.connections.unreachable' => [...config("database.connections.{$original}"), 'host' => '127.0.0.1', 'port' => 1],
        'database.default' => 'unreachable',
    ]);

    try {
        PanelPath::forgetMirror();

        expect(PanelPath::resolve())->toBe('admin')
            ->and(PanelPath::readMirror())->toBeNull();
    } finally {
        config(['database.default' => $original]);
    }
});

it('rebuilds a missing mirror from the stored setting', function () {
    DB::table('settings')->where(['group' => 'panel', 'name' => 'path'])->update(['payload' => json_encode('yonetim')]);
    PanelPath::forgetMirror();

    expect(PanelPath::resolve())->toBe('yonetim')
        ->and(PanelPath::readMirror())->toBe('yonetim');
});

it('shows, sets, syncs and resets the address from the command line', function () {
    $this->artisan('panel:path')->expectsOutputToContain(url('admin/login'))->assertSuccessful();
    $this->artisan('panel:path', ['--set' => 'api'])->assertFailed();
    $this->artisan('panel:path', ['--set' => 'yonetim'])->assertSuccessful();

    expect(PanelPath::readMirror())->toBe('yonetim');

    $this->artisan('panel:path', ['--raw' => true])->expectsOutput('yonetim')->assertSuccessful();

    PanelPath::writeMirror('baska');
    $this->artisan('panel:path', ['--sync' => true])->assertSuccessful();

    expect(PanelPath::readMirror())->toBe('yonetim');

    $this->artisan('panel:path', ['--reset' => true])->assertSuccessful();

    expect(PanelPath::readMirror())->toBe('admin')
        ->and(app(PanelSettings::class)->refresh()->path)->toBe('admin');
});

it('has the new texts in every language', function (string $locale) {
    foreach (['settings.panel_path.section', 'settings.panel_path.warning', 'settings.panel_path.errors.reserved', 'activity.events.panel_path_changed', 'permissions.actions.manage_panel_path'] as $key) {
        expect(trans()->hasForLocale($key, $locale))->toBeTrue("{$locale}: {$key}");
    }
})->with(['tr', 'en', 'de', 'fr', 'nl']);
