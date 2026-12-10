<?php

use App\Filament\Pages\ManageLicenseServerSettings;
use App\Filament\Resources\Licensing\LicenseCheckLogs\LicenseCheckLogExporter;
use App\Filament\Resources\Licensing\LicenseCheckLogs\Pages\ListLicenseCheckLogs;
use App\Models\License;
use App\Models\LicenseModule;
use App\Models\LicenseModuleRequest;
use App\Models\Plan;
use App\Models\User;
use App\Services\Licensing\Health\LicenseServerHealth;
use App\Services\Licensing\Http\ProxyMisconfigurationSignal;
use App\Services\Licensing\LicenseOptions;
use App\Services\Licensing\ModuleKeyRules;
use App\Services\Licensing\Release\DownloadLinkIssuer;
use App\Settings\LicenseServerSettings;
use App\Support\Security\EncryptedColumns;
use Filament\Actions\ExportAction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Tests\Feature\Licensing\Update\UpdateScenario;

uses(UpdateScenario::class);

beforeEach(fn () => $this->bootScenario());
afterEach(fn () => $this->shutdownScenario());

it('builds download links from APP_URL, not from the request host or scheme', function () {
    config(['app.url' => 'https://downloads.example.test']);
    $release = $this->publishRelease('1.1.0');

    $issued = app(DownloadLinkIssuer::class)->issue($this->license, $release);

    expect($issued['url'])->toStartWith('https://downloads.example.test/')
        ->and(app('url')->to('/probe'))->not->toContain('downloads.example.test');
});

it('resolves license options from the panel settings and falls back to config when a value is empty', function () {
    config(['licensing.defaults.grace_days' => 4, 'licensing.defaults.max_activations' => 2]);
    $options = app(LicenseOptions::class);

    expect($options->defaultGraceDays())->toBe(4)->and($options->defaultMaxActivations())->toBe(2);

    $settings = app(LicenseServerSettings::class);
    $settings->default_grace_days = 9;
    $settings->default_max_activations = 500;
    $settings->purchase_url = 'https://shop.example.test/buy';
    $settings->auto_suspend_on_sharing = true;
    $settings->save();

    expect($options->defaultGraceDays())->toBe(9)
        ->and($options->defaultMaxActivations())->toBe(20)
        ->and($options->purchaseUrl())->toBe('https://shop.example.test/buy')
        ->and($options->autoSuspendOnSharing())->toBeTrue();
});

it('rejects unsafe purchase urls', function (string $url) {
    $settings = app(LicenseServerSettings::class);
    $settings->purchase_url = $url;
    $settings->save();

    expect(app(LicenseOptions::class)->purchaseUrl())->toBeNull();
})->with(['http://shop.example.test', 'https://user:secret@shop.example.test', 'https://shop.example.test/buy#frag', 'ftp://x']);

it('lets only authorized users open the license server settings page and refuses saving without the update permission', function (string $role, bool $canView, bool $canSave) {
    test()->actingAs(User::factory()->{$role}()->create());

    expect(ManageLicenseServerSettings::canAccess())->toBe($canView);

    if ($canView && ! $canSave) {
        // Görme izni kaydetme izni değildir: salt okunur rol doğrudan çağırsa bile 403 alır.
        Livewire::test(ManageLicenseServerSettings::class)->fillForm(['default_grace_days' => 11])->call('save')->assertForbidden();

        app()->forgetInstance(LicenseServerSettings::class);
        expect(app(LicenseServerSettings::class)->default_grace_days)->not->toBe(11);
    }
})->with([['owner', true, true], ['admin', true, true], ['viewer', true, false], ['editor', false, false]]);

it('saves the settings page values behind the password check and falls back to the system default for blanks', function () {
    test()->actingAs(User::factory()->owner()->create());
    config(['licensing.defaults.max_activations' => 2]);

    // Kritik alan (otomatik askı) formda ilk kez belirlendiği için kayıt parola penceresi ister.
    Livewire::test(ManageLicenseServerSettings::class)
        ->fillForm(['default_grace_days' => 12, 'default_max_activations' => null, 'sharing_alert_threshold' => 5])
        ->call('save')
        ->assertActionMounted('confirmSudo')
        ->setActionData(['sudo_password' => 'password'])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    app()->forgetInstance(LicenseServerSettings::class);
    app()->forgetInstance(LicenseOptions::class);
    $options = app(LicenseOptions::class);

    expect($options->defaultGraceDays())->toBe(12)
        ->and($options->sharingAlertThreshold())->toBe(5)
        ->and($options->defaultMaxActivations())->toBe(2);
});

it('refuses out-of-range values on the settings page', function () {
    test()->actingAs(User::factory()->owner()->create());

    Livewire::test(ManageLicenseServerSettings::class)
        ->fillForm(['default_grace_days' => 999, 'check_log_retention_days' => 1])
        ->call('save')
        ->assertHasFormErrors(['default_grace_days', 'check_log_retention_days']);
});

it('reports a healthy server and fails on a missing signing key file', function () {
    $this->artisan('licensing:health')->assertSuccessful();

    unlink($this->keysDirectory.'/'.$this->signingKey->kid.'.pem');

    $this->artisan('licensing:health')->assertFailed();
});

it('flags a non-https or local APP_URL only in production', function () {
    config(['app.url' => 'http://localhost']);
    expect(collect(app(LicenseServerHealth::class)->issues())->pluck('code')->all())->not->toContain('app_url_not_https');

    app()->detectEnvironment(fn (): string => 'production');

    $codes = collect(app(LicenseServerHealth::class)->issues())->pluck('code')->all();

    expect($codes)->toContain('app_url_not_https', 'app_url_local');

    config(['app.url' => 'https://license.example.com']);
    $codes = collect(app(LicenseServerHealth::class)->issues())->pluck('code')->all();
    expect($codes)->not->toContain('app_url_not_https')->not->toContain('app_url_local');
});

it('raises the proxy signal when proxy headers arrive while TRUSTED_PROXIES is empty', function () {
    config(['security.trusted_proxies' => null]);
    Cache::forget('license:proxy-untrusted');

    $this->callLicense('check', ['key' => $this->license->key, 'domain' => self::DOMAIN], ['X-Forwarded-For' => '203.0.113.9']);

    expect(ProxyMisconfigurationSignal::raised())->toBeTrue()
        ->and(collect(app(LicenseServerHealth::class)->issues())->pluck('code')->all())->toContain('proxy_untrusted');
});

it('stays quiet about proxies when they are trusted or no proxy header is present', function () {
    Cache::forget('license:proxy-untrusted');
    config(['security.trusted_proxies' => '10.0.0.0/8']);
    $this->callLicense('check', ['key' => $this->license->key, 'domain' => self::DOMAIN], ['X-Forwarded-For' => '203.0.113.9']);

    config(['security.trusted_proxies' => null]);
    $this->callLicense('check', ['key' => $this->license->key, 'domain' => self::DOMAIN]);

    expect(ProxyMisconfigurationSignal::raised())->toBeFalse();
});

it('detects server clock skew against the configured time source', function () {
    config(['licensing.health.time_source_url' => 'https://time.example.test/']);
    Http::fake(['time.example.test/*' => Http::response('', 200, ['Date' => gmdate('D, d M Y H:i:s', time() - 3600).' GMT'])]);

    $issues = app(LicenseServerHealth::class)->issues();

    expect(collect($issues)->pluck('code')->all())->toContain('clock_skew');
    $this->artisan('licensing:health')->assertFailed();
});

it('accepts a clock within tolerance', function () {
    config(['licensing.health.time_source_url' => 'https://time.example.test/']);
    Http::fake(['time.example.test/*' => Http::response('', 200, ['Date' => gmdate('D, d M Y H:i:s', time() - 2).' GMT'])]);

    $codes = collect(app(LicenseServerHealth::class)->issues())->pluck('code')->all();
    expect($codes)->not->toContain('clock_skew')->not->toContain('clock_source_unreachable');
});

it('warns when the time source cannot be reached', function () {
    config(['licensing.health.time_source_url' => 'https://time.example.test/']);
    Http::fake(['time.example.test/*' => Http::response('', 500)]);

    expect(collect(app(LicenseServerHealth::class)->issues())->pluck('code')->all())->toContain('clock_source_unreachable');
});

it('re-writes decryptable license keys, keeps the hash consistent and supports a dry run', function () {
    $license = License::factory()->create();
    $before = DB::table('licenses')->where('id', $license->getKey())->value('key');

    $this->artisan('licensing:keys:reencrypt', ['--dry-run' => true])->assertSuccessful();
    expect(DB::table('licenses')->where('id', $license->getKey())->value('key'))->toBe($before);

    $this->artisan('licensing:keys:reencrypt')->assertSuccessful();

    $after = DB::table('licenses')->where('id', $license->getKey())->value('key');
    expect($after)->not->toBe($before)
        ->and(Crypt::decryptString($after))->toBe($license->key)
        ->and($license->refresh()->key)->toBe($license->key);
});

it('leaves a license untouched when its stored hash does not match the decrypted key', function () {
    $license = License::factory()->create();
    DB::table('licenses')->where('id', $license->getKey())->update(['key_hash' => str_repeat('0', 64)]);
    $before = DB::table('licenses')->where('id', $license->getKey())->value('key');

    $this->artisan('licensing:keys:reencrypt')->assertFailed();

    expect(DB::table('licenses')->where('id', $license->getKey())->value('key'))->toBe($before);
});

it('validates module keys against the ERP wire format and forbids core', function (string $key, bool $valid) {
    $passes = Validator::make(['key' => $key], ['key' => ModuleKeyRules::rules()])->passes();

    expect($passes)->toBe($valid);
})->with([
    ['hr', true], ['service_field', true], ['project2', true],
    ['Hr-Plus', false], ['Production', false], ['core', false], ['1hr', false], ['hr plus', false], ['hr-plus', false],
]);

it('locks a module key that is already attached to a plan, a grant or a request', function () {
    $free = $this->makeModule('free_one');
    $inPlan = $this->makeModule('plan_one');
    $granted = $this->makeModule('grant_one');
    $requested = $this->makeModule('request_one');
    $plan = Plan::create(['code' => 'p1', 'name' => ['en' => 'P'], 'is_active' => true]);
    $this->attachToPlan($plan, [$inPlan]);
    LicenseModule::factory()->create(['module_id' => $granted->getKey()]);
    LicenseModuleRequest::factory()->create(['module_id' => $requested->getKey()]);

    expect(ModuleKeyRules::isInUse($free))->toBeFalse()
        ->and(ModuleKeyRules::isInUse($inPlan))->toBeTrue()
        ->and(ModuleKeyRules::isInUse($granted))->toBeTrue()
        ->and(ModuleKeyRules::isInUse($requested))->toBeTrue()
        ->and(ModuleKeyRules::isInUse(null))->toBeFalse();
});

it('masks the last part of exported ip addresses', function () {
    expect(LicenseCheckLogExporter::maskIp('203.0.113.77'))->toBe('203.0.113.x')
        ->and(LicenseCheckLogExporter::maskIp('2001:db8:85a3:8d3:1319:8a2e:370:7344'))->toBe('2001:db8:85a3:8d3:x:x:x:x')
        ->and(LicenseCheckLogExporter::maskIp('2001:db8::1'))->toBe('2001:db8:0:0:x:x:x:x')
        ->and(LicenseCheckLogExporter::maskIp('fe80::1'))->toBe('fe80:0:0:0:x:x:x:x')
        ->and(LicenseCheckLogExporter::maskIp('::ffff:192.0.2.1'))->toBe('192.0.2.x')
        ->and(LicenseCheckLogExporter::maskIp('not-an-ip'))->toBe('x');
});

it('offers the request-log export only to roles that can read the log', function (string $role, bool $visible) {
    test()->actingAs(User::factory()->{$role}()->create());

    $component = Livewire::test(ListLicenseCheckLogs::class);
    // Günlüğü okuyamayan rol sayfayı hiç açamaz, dolayısıyla dışa aktarma eylemini de göremez.
    $visible ? $component->assertActionVisible(ExportAction::class) : $component->assertForbidden();
})->with([['owner', true], ['admin', true], ['support', true], ['viewer', false], ['editor', false]]);

it('re-writes every other encrypted column of the application as well', function () {
    $user = User::factory()->create(['app_authentication_secret' => 'JBSWY3DPEHPK3PXP']);
    $before = DB::table('users')->where('id', $user->getKey())->value('app_authentication_secret');

    $this->artisan('licensing:keys:reencrypt')->assertSuccessful();

    $after = DB::table('users')->where('id', $user->getKey())->value('app_authentication_secret');
    expect($after)->not->toBe($before)
        ->and(Crypt::decryptString($after))->toBe('JBSWY3DPEHPK3PXP')
        ->and(EncryptedColumns::map())->toHaveKeys(['licenses', 'users', 'support_mailboxes', 'payment_methods', 'webhook_endpoints']);
});
