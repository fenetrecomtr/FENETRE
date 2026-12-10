<?php

use App\Services\Licensing\Health\LicenseServerHealth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\Contract\ContractTestCase;
use Tests\Contract\Support\ContractViolation;

uses(ContractTestCase::class);

/*
| Sözleşme kapsamı C-25: sunucu saati. ERP istemcisi cevabı yalnız dar bir pencerede (24 sa; paket indirmede 300 sn)
| kabul eder; sunucu saati kayarsa bütün cevaplar reddedilir. Bu yüzden `server_time` her zaman sunucu saatidir.
*/

it('reports server_time from the server clock to the second, forwards and backwards', function (int $offsetSeconds) {
    Carbon::setTestNow(Carbon::parse('2030-06-15 12:00:00', 'UTC')->addSeconds($offsetSeconds));

    $payload = $this->verified($this->callLicense('check', $this->bodyFor('check'))->assertOk()->json(), 'check');

    expect($payload['server_time'])->toBe(now()->utc()->toIso8601String());

    Carbon::setTestNow();
})->with([0, 3600, -3600, 86_400 * 3]);

it('lets the verifier reject an answer whose server clock drifted outside the window', function () {
    $envelope = $this->callLicense('check', $this->bodyFor('check'))->assertOk()->json();

    Carbon::setTestNow(now()->addDays(2));

    expect(fn () => $this->verified($envelope, 'check'))->toThrow(ContractViolation::class);

    Carbon::setTestNow();
});

it('lets licensing:health report the skew against a time source', function () {
    config(['licensing.health.time_source_url' => 'https://time.example.test/']);
    Http::fake(['time.example.test/*' => Http::response('', 200, ['Date' => gmdate('D, d M Y H:i:s', time() + 7200).' GMT'])]);

    $this->artisan('licensing:health')->assertFailed();

    // Başarısızlığın nedeni başka bir sağlık sorunu değil, saat kaymasıdır.
    expect(array_column(app(LicenseServerHealth::class)->issues(), 'code'))->toContain('clock_skew');
});
