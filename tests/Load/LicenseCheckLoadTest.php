<?php

use App\Models\License;
use App\Models\LicenseCheckLog;
use App\Models\Module;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;
use Tests\Support\Security\Measure;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class, InteractsWithLicenseServer::class);

/*
| Lisans `check` ucu için küçük ölçekli yük ve sayaç testleri (süreç içi). Eşikler `thresholds.php` içindedir.
*/

beforeEach(function () {
    $this->bootLicenseServer();
    $this->limits = require __DIR__.'/thresholds.php';
    config(['licensing.limits.global_per_minute' => 10_000, 'licensing.limits.check_per_hour' => 10_000, 'licensing.limits.activate_per_minute' => 10_000, 'licensing.limits.activate_per_hour_ip' => 10_000]);
});
afterEach(fn () => $this->shutdownLicenseServer());

/** Etkin, ayrı alan adına bağlı lisans üretir ve bağlanmış alan adını döndürür. @return array{key: string, domain: string} */
function activatedLicense(object $test, int $index): array
{
    $license = License::factory()->create();
    $body = ['key' => $license->key, 'domain' => "load{$index}.example.test"];
    $test->postJson('/'.config('licensing.route_prefix').'/activate', $body)->assertOk();

    return $body;
}

it('answers fifty checks for fifty different licenses without a server error within the latency budget', function () {
    $bodies = array_map(fn (int $i): array => activatedLicense($this, $i), range(1, 50));
    LicenseCheckLog::query()->delete();
    $statuses = [];

    $timings = Measure::timings(function (int $i) use ($bodies, &$statuses): void {
        $statuses[] = $this->postJson('/'.config('licensing.route_prefix').'/check', $bodies[$i - 1])->getStatusCode();
    }, 50);

    expect(array_unique($statuses))->toBe([200])
        ->and(Measure::percentile($timings, 95))->toBeLessThan($this->limits['license_check_p95_ms'])
        ->and(max($timings))->toBeLessThan($this->limits['license_check_max_ms'])
        ->and(LicenseCheckLog::query()->count())->toBe(50);
})->group('load');

it('keeps the query count of a check bounded and independent of the module count (N+1 guard)', function () {
    $one = activatedLicense($this, 1);
    $license = License::query()->latest('id')->first();
    $route = '/'.config('licensing.route_prefix').'/check';

    $this->postJson($route, $one)->assertOk(); // ısınma: bağ, anahtar önbelleği
    $few = Measure::queries(fn () => $this->postJson($route, $one)->assertOk());

    $modules = array_map(fn (int $i): Module => Module::query()->create(['key' => "load_mod_{$i}", 'name' => ['en' => "Load {$i}"], 'is_active' => true]), range(1, 12));
    $license->plan->modules()->syncWithoutDetaching(array_map(fn (Module $module): int => $module->getKey(), $modules));
    $this->postJson($route, $one)->assertOk();
    $many = Measure::queries(fn () => $this->postJson($route, $one)->assertOk());

    expect($few)->toBeLessThanOrEqual($this->limits['license_check_max_queries'])
        ->and($many - $few)->toBeLessThanOrEqual($this->limits['license_check_query_growth_per_module']);
})->group('load');

it('enforces the hourly check limit exactly: request N+1 is 429 with Retry-After and other licenses are unaffected', function () {
    config(['licensing.limits.check_per_hour' => 12]);
    $first = activatedLicense($this, 1);
    $second = activatedLicense($this, 2);
    $route = '/'.config('licensing.route_prefix').'/check';

    $statuses = array_map(fn (): int => $this->postJson($route, $first)->getStatusCode(), range(1, 15));
    $limited = $this->postJson($route, $first);

    expect(array_slice($statuses, 0, 12))->each->toBe(200)
        ->and(array_slice($statuses, 12))->each->toBe(429)
        ->and((int) $limited->headers->get('Retry-After'))->toBeGreaterThan(0)
        ->and($this->postJson($route, $second)->getStatusCode())->toBe(200);
})->group('load');

it('does not let a flood of rate-limited calls bloat the call log (at most one row per minute per ip)', function () {
    config(['licensing.limits.check_per_hour' => 1]);
    $body = activatedLicense($this, 1);
    $route = '/'.config('licensing.route_prefix').'/check';
    $this->postJson($route, $body)->assertOk();
    LicenseCheckLog::query()->delete();

    foreach (range(1, 200) as $_) {
        $this->postJson($route, $body);
    }

    expect(LicenseCheckLog::query()->count())->toBeLessThanOrEqual(1);
})->group('load');
