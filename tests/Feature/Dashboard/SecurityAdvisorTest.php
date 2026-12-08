<?php

use App\Contracts\Dashboard\SecurityMetrics;
use App\Models\Dashboard\DashboardAlertDismissal;
use App\Models\License;
use App\Models\LicenseRelease;
use App\Models\LicenseSigningKey;
use App\Models\SeoTextFile;
use App\Models\User;
use App\Services\Search\SearchEngineHealth;
use App\Settings\SeoSettings;
use App\Support\Dashboard\Rows\SecurityAlert;
use App\Support\Dashboard\Security\AlertSeverity;
use App\Support\Dashboard\Security\LockedAccountsCheck;
use App\Support\Dashboard\Security\SecurityAdvisor;
use App\Support\Dashboard\Security\SecurityAlertKey;
use App\Support\Dashboard\Security\SecurityAlertSnoozer;
use App\Support\Dashboard\Security\SecurityCheck;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/** Uyarıları anahtara göre döndürür. */
function dashAdvisorAlerts(): array
{
    return collect(app(SecurityAdvisor::class)->alerts())->keyBy('key')->all();
}

function dashPublishSecurityTxt(?string $expires): void
{
    $settings = app(SeoSettings::class);
    $settings->security_contacts = ['security@example.com'];
    $settings->security_expires = $expires;
    $settings->save();
    SeoTextFile::where('key', 'security')->first()->update(['is_enabled' => true]);
}

it('is quiet on a healthy installation and exposes the empty state', function () {
    dashPublishSecurityTxt(now()->addMonths(6)->toDateString());
    app()->detectEnvironment(fn () => 'testing');

    expect(array_keys(dashAdvisorAlerts()))->toBe([])
        ->and(app(SecurityMetrics::class)->alerts()->isEmpty())->toBeTrue();
});

it('flags security.txt states: disabled, missing expires, expired and expiring', function () {
    expect(dashAdvisorAlerts()['security_txt']->detail)->toBe('disabled')
        ->and(dashAdvisorAlerts()['security_txt']->severity)->toBe('info');

    dashPublishSecurityTxt(null);
    expect(dashAdvisorAlerts()['security_txt']->detail)->toBe('missing_expires');

    dashPublishSecurityTxt(now()->subDays(2)->toDateString());
    expect(dashAdvisorAlerts()['security_txt']->detail)->toBe('expired')
        ->and(dashAdvisorAlerts()['security_txt']->severity)->toBe('critical');

    dashPublishSecurityTxt(now()->addDays(10)->toDateString());
    $alert = dashAdvisorAlerts()['security_txt'];
    expect($alert->detail)->toBe('expiring')
        ->and($alert->severity)->toBe('warning')
        ->and($alert->params['days'])->toBe(10);
});

it('counts privileged accounts without MFA without revealing who they are', function () {
    config(['security.mfa_required_roles' => ['owner', 'admin']]);
    User::factory()->owner()->create(['app_authentication_secret' => 'enrolled']);
    User::factory()->admin()->create(['email' => 'secret-admin@example.test']);
    User::factory()->admin()->create(['is_active' => false]);
    User::factory()->create();

    $alert = dashAdvisorAlerts()['admin_mfa'];

    expect($alert->params)->toBe(['count' => 1])
        ->and(json_encode($alert))->not->toContain('secret-admin@example.test');
});

it('flags a failed-login spike with escalating severity', function () {
    $insert = fn (int $count) => DB::table('login_attempts')->insert(array_fill(0, $count, ['email_hash' => str_repeat('a', 64), 'ip' => '203.0.113.9', 'outcome' => 'bad_credentials', 'created_at' => now()]));

    $insert(24);
    expect(dashAdvisorAlerts())->not->toHaveKey('failed_logins');

    $insert(1);
    expect(dashAdvisorAlerts()['failed_logins']->severity)->toBe('warning');

    $insert(80);
    expect(dashAdvisorAlerts()['failed_logins']->severity)->toBe('critical');
});

it('flags locked accounts, failed jobs and unsigned releases', function () {
    User::factory()->create(['locked_until' => now()->addHour()]);
    DB::table('failed_jobs')->insert(['uuid' => (string) Str::uuid(), 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'x', 'failed_at' => now()]);
    LicenseRelease::factory()->published()->create(['sha256' => null]);
    LicenseRelease::factory()->published()->create(['sha256' => str_repeat('a', 64), 'signature' => 'sig']);

    $alerts = dashAdvisorAlerts();

    expect($alerts['locked_accounts']->params['count'])->toBe(1)
        ->and($alerts['failed_jobs']->params['count'])->toBe(1)
        ->and($alerts['unsigned_release']->severity)->toBe('critical')
        ->and($alerts['unsigned_release']->params['count'])->toBe(1);
});

it('checks the signing key lifecycle', function () {
    expect(dashAdvisorAlerts())->not->toHaveKey('signing_key');

    License::factory()->create();
    expect(dashAdvisorAlerts()['signing_key']->detail)->toBe('no_active_key');

    $key = LicenseSigningKey::factory()->active()->create();
    expect(dashAdvisorAlerts())->not->toHaveKey('signing_key');

    $key->forceFill(['activated_at' => now()->subDays(400)])->save();
    expect(dashAdvisorAlerts()['signing_key']->detail)->toBe('rotation_due');

    LicenseSigningKey::factory()->create(); // sonraki anahtar hazır
    expect(dashAdvisorAlerts())->not->toHaveKey('signing_key');
});

it('warns about debug mode only in production', function () {
    config(['app.debug' => true]);
    expect(dashAdvisorAlerts())->not->toHaveKey('debug_mode');

    app()->detectEnvironment(fn () => 'production');
    expect(dashAdvisorAlerts()['debug_mode']->severity)->toBe('critical');
});

it('checks reverb reachability only when realtime is enabled', function () {
    config(['reverb.servers.reverb.host' => '127.0.0.1', 'reverb.servers.reverb.port' => 1]);
    expect(dashAdvisorAlerts())->not->toHaveKey('realtime');

    config(['panel.realtime.enabled' => true]);
    expect(dashAdvisorAlerts()['realtime']->params)->toBe(['port' => 1]);
});

it('checks meilisearch reachability only when it is the configured engine', function () {
    $healthy = false;
    Http::fake(function () use (&$healthy) {
        return $healthy ? Http::response(['status' => 'available']) : Http::response(['status' => 'unavailable'], 503);
    });
    expect(dashAdvisorAlerts())->not->toHaveKey('search');

    config(['scout.driver' => 'meilisearch']);
    expect(dashAdvisorAlerts()['search']->detail)->toBe('unreachable');

    $healthy = true;
    expect(dashAdvisorAlerts())->not->toHaveKey('search')
        ->and(app(SearchEngineHealth::class)->isReachable())->toBeTrue();
});

it('orders alerts by severity and survives a crashing check', function () {
    dashPublishSecurityTxt(now()->subDay()->toDateString()); // critical
    User::factory()->create(['locked_until' => now()->addHour()]); // warning
    app()->bind(LockedAccountsCheck::class, fn () => new class implements SecurityCheck
    {
        public function evaluate(): ?SecurityAlert
        {
            throw new RuntimeException('broken check');
        }
    });

    $alerts = app(SecurityAdvisor::class)->alerts();

    expect($alerts[0]->severity)->toBe('critical')
        ->and(collect($alerts)->pluck('key'))->not->toContain('locked_accounts');
});

it('renders alert texts from the language files in every locale', function () {
    dashPublishSecurityTxt(now()->addDays(5)->toDateString());
    $alert = dashAdvisorAlerts()['security_txt'];

    foreach (['tr', 'en', 'de', 'fr', 'nl'] as $locale) {
        app()->setLocale($locale);
        expect($alert->message())->not->toContain('dashboard_data.')
            ->and($alert->title())->not->toContain('dashboard_data.');
    }
});

it('snoozes alerts per user, caps critical alerts at 24 hours and requires the dismiss permission', function () {
    dashPublishSecurityTxt(now()->subDay()->toDateString()); // critical
    $admin = User::factory()->admin()->create();
    $viewer = User::factory()->create();
    $snoozer = app(SecurityAlertSnoozer::class);

    $until = $snoozer->snooze($admin, SecurityAlertKey::SecurityTxt, 24 * 30);

    expect($until->diffInHours(now(), true))->toBeLessThanOrEqual(24)
        ->and(app(SecurityAdvisor::class)->visibleTo($admin, app(SecurityAdvisor::class)->alerts()))->toBe([])
        ->and(app(SecurityAdvisor::class)->visibleTo(User::factory()->owner()->create(), app(SecurityAdvisor::class)->alerts()))->toHaveCount(1)
        ->and(fn () => $snoozer->snooze($viewer, SecurityAlertKey::SecurityTxt, 1))->toThrow(AuthorizationException::class);

    $this->travel(25)->hours();
    expect(app(SecurityAdvisor::class)->visibleTo($admin, app(SecurityAdvisor::class)->alerts()))->toHaveCount(1)
        ->and($snoozer->prune())->toBe(1)
        ->and(DashboardAlertDismissal::query()->count())->toBe(0);
});

it('allows non-critical alerts to be snoozed up to thirty days', function () {
    $admin = User::factory()->admin()->create();
    dashPublishSecurityTxt(now()->addDays(10)->toDateString()); // warning

    $until = app(SecurityAlertSnoozer::class)->snooze($admin, SecurityAlertKey::SecurityTxt, 24 * 10);

    expect((int) round(now()->diffInHours($until, true)))->toBe(240);
});

it('keeps the severity ranking consistent', function () {
    expect(AlertSeverity::Critical->rank())->toBeGreaterThan(AlertSeverity::Warning->rank())
        ->and(AlertSeverity::Warning->rank())->toBeGreaterThan(AlertSeverity::Info->rank());
});

it('does not let a user pre-snooze an alert that is not firing beyond the critical limit', function () {
    $admin = User::factory()->admin()->create();

    $until = app(SecurityAlertSnoozer::class)->snooze($admin, SecurityAlertKey::LockedAccounts, 24 * 30);

    expect((int) round(now()->diffInHours($until, true)))->toBeLessThanOrEqual(24);
});

it('shows an alert again when a long snooze outlives its escalation to critical', function () {
    $admin = User::factory()->admin()->create();
    dashPublishSecurityTxt(now()->addDays(10)->toDateString()); // warning
    app(SecurityAlertSnoozer::class)->snooze($admin, SecurityAlertKey::SecurityTxt, 24 * 20);

    expect(app(SecurityAdvisor::class)->visibleTo($admin, app(SecurityAdvisor::class)->alerts()))->toBe([]);

    $this->travel(11)->days(); // security.txt süresi doldu: uyarı kritik oldu, erteleme 24 saati aştı
    expect(app(SecurityAdvisor::class)->visibleTo($admin, app(SecurityAdvisor::class)->alerts()))->toHaveCount(1);
});
