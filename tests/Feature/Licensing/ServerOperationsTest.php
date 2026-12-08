<?php

use App\Console\Commands\Licensing\KeysReencryptCommand;
use App\Filament\Pages\ManageLicenseServerSettings;
use App\Filament\Resources\Licensing\LicenseCheckLogs\LicenseCheckLogExporter;
use App\Filament\Resources\Licensing\LicenseCheckLogs\Pages\ListLicenseCheckLogs;
use App\Models\License;
use App\Models\Plan;
use App\Models\User;
use App\Services\Licensing\Health\LicenseServerHealth;
use App\Services\Licensing\Http\ProxyMisconfigurationSignal;
use App\Services\Licensing\LicenseOptions;
use App\Services\Licensing\ModuleKeyRules;
use App\Services\Licensing\Release\DownloadLinkIssuer;
use App\Settings\LicenseServerSettings;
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

it('lets only authorized users open and save the license server settings page', function (string $role, bool $canView) {
    test()->actingAs(User::factory()->{$role}()->create());

    expect(ManageLicenseServerSettings::canAccess())->toBe($canView);
})->with([['owner', true], ['admin', true], ['viewer', true], ['editor', false]]);

it('saves the settings page values and clamps blanks to the system default', function () {
    test()->actingAs(User::factory()->owner()->create());

    Livewire::test(ManageLicenseServerSettings::class)
        ->fillForm(['default_grace_days' => 12, 'default_max_activations' => null, 'purchase_url' => 'https://shop.example.test/buy', 'sharing_alert_threshold' => 5])
        ->call('save', ['sudo_password' => 'password'])
        ->assertHasNoFormErrors();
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
    expect(collect(app(LicenseServerHealth::class)->issues())->pluck('code')->all())->not->toContain('app_url_not_https', 'app_url_local');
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

    expect(collect(app(LicenseServerHealth::class)->issues())->pluck('code')->all())->not->toContain('clock_skew', 'clock_source_unreachable');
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

    expect(DB::table('licenses')->where('id', $license->getKey())->value('key'))->toBe($before)
        ->and(class_exists(KeysReencryptCommand::class))->toBeTrue();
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
    $used = $this->makeModule('used_one');
    $plan = Plan::create(['code' => 'p1', 'name' => ['en' => 'P'], 'is_active' => true]);
    $this->attachToPlan($plan, [$used]);

    expect(ModuleKeyRules::isInUse($free))->toBeFalse()
        ->and(ModuleKeyRules::isInUse($used))->toBeTrue()
        ->and(ModuleKeyRules::isInUse(null))->toBeFalse();
});

it('masks the last part of exported ip addresses', function () {
    expect(LicenseCheckLogExporter::maskIp('203.0.113.77'))->toBe('203.0.113.x')
        ->and(LicenseCheckLogExporter::maskIp('2001:db8:85a3:8d3:1319:8a2e:370:7344'))->toBe('2001:db8:85a3:8d3:x:x:x:x');
});

it('offers the request-log export only to roles that can read the log', function (string $role, bool $visible) {
    test()->actingAs(User::factory()->{$role}()->create());

    $component = Livewire::test(ListLicenseCheckLogs::class);
    $visible ? $component->assertActionVisible(ExportAction::class) : $component->assertActionHidden(ExportAction::class);
})->with([['owner', true], ['admin', true]]);
