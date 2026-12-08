<?php

use App\Models\LicenseCheckLog;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class);

beforeEach(fn () => $this->bootLicenseServer());
afterEach(fn () => $this->shutdownLicenseServer());

it('answers a check with a bounded number of queries independent of module count', function () {
    $license = $this->makeLicense();
    $this->attachToPlan($license->plan, array_map(fn (int $i) => $this->makeModule('mod_'.$i), range(1, 8)));
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];
    $this->answer('activate', $body);

    DB::enableQueryLog();
    $this->callLicense('check', $body)->assertOk();
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    // Lisans, bağ, plan modülleri, istisnalar, imza anahtarı, son kontrol yazımı, günlük satırı ve birkaç sayaç.
    expect($queries)->toBeLessThanOrEqual(18);
});

it('handles two hundred consecutive checks within a generous regression budget', function () {
    config(['licensing.limits.check_per_hour' => 1000, 'licensing.limits.global_per_minute' => 1000]);
    $license = $this->makeLicense();
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];
    $this->answer('activate', $body);

    $startedAt = microtime(true);

    foreach (range(1, 200) as $_) {
        $this->callLicense('check', $body)->assertOk();
    }

    expect(microtime(true) - $startedAt)->toBeLessThan(60.0)
        ->and(LicenseCheckLog::query()->count())->toBe(201);
});
