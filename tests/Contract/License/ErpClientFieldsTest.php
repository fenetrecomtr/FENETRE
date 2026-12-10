<?php

use App\Enums\Licensing\LicenseVerdict;
use Database\Seeders\CatalogSampleSeeder;
use Illuminate\Support\Facades\Route;
use Tests\Contract\ContractTestCase;
use Tests\Contract\Support\ClientRules;
use Tests\Contract\Support\ErpClientSource;

uses(ContractTestCase::class);

/*
| Alan adı birebirliği: ERP istemci KAYNAĞI okunarak çıkarılan alan listeleri ile sunucunun cevap/istek alanları karşılaştırılır.
| İstemci kodu yalnız okunur (hiçbir sınıfı yüklenmez); ERP dizini yoksa testler atlanır.
*/

beforeEach(function () {
    if (! ErpClientSource::available()) {
        $this->markTestSkipped('ERP istemci kaynağı bulunamadı (ERP_CLIENT_SOURCE veya kardeş dizin).');
    }
});

it('asks exactly the five endpoints the server serves', function () {
    $served = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => in_array('POST', $route->methods(), true) && str_starts_with($route->uri(), config('licensing.route_prefix').'/'))
        ->map(fn ($route) => substr($route->uri(), strlen(config('licensing.route_prefix')) + 1))
        ->reject(fn (string $uri) => str_contains($uri, '{'))
        ->sort()->values()->all();

    $asked = ErpClientSource::actions();
    $declared = array_keys(ClientRules::ACTIONS);
    sort($declared);

    expect($asked)->toBe($declared)->and($served)->toBe($declared);
});

it('receives from the server every field the client reads', function (string $action) {
    $this->publishRelease('1.1.0');
    $this->makeModule('hr');
    $this->attachToPlan($this->license->plan, [$this->makeModule('accounting')]);

    $payload = $this->verified($this->envelope($action), $action);
    $missing = array_values(array_diff(ErpClientSource::readFields($action), array_keys($payload)));

    expect($missing)->toBe([], "{$action}: istemcinin okuduğu ama sunucunun göndermediği alanlar");
})->with(array_keys(ClientRules::ACTIONS));

it('reads the documented fields per endpoint', function () {
    // Çıkarım mantığının kendisini sabitler: istemci davranışı değişirse bu liste bilinçli güncellenir.
    expect(ErpClientSource::readFields('activate'))->toBe(['domain', 'entitlements', 'expires_at', 'grace_ends_at', 'key_hash', 'server_time', 'status'])
        ->and(ErpClientSource::readFields('update/download'))->toBe(['action', 'domain', 'key_hash', 'server_time', 'sha256', 'url', 'version'])
        ->and(ErpClientSource::readFields('module/request'))->toContain('url', 'action');
});

it('accepts every field the client sends', function (string $action) {
    $this->makeModule('hr');
    $sent = ErpClientSource::sentFields($action);
    $values = ['key' => $this->license->key, 'domain' => 'Erp.EXAMPLE.test', 'module' => 'hr', 'version' => '1.0.0'];

    expect($sent)->toContain('key', 'domain');
    $this->callLicense($action, array_intersect_key($values, array_flip($sent)))->assertOk();
})->with(array_keys(ClientRules::ACTIONS));

it('sends no more than the server knows', function () {
    expect(ErpClientSource::sentFields('activate'))->toBe(['key', 'domain'])
        ->and(ErpClientSource::sentFields('update/check'))->toBe(['key', 'domain', 'version'])
        ->and(ErpClientSource::sentFields('update/download'))->toBe(['key', 'domain', 'version'])
        ->and(ErpClientSource::sentFields('module/request'))->toBe(['key', 'domain', 'module']);
});

it('knows exactly the status values the server can produce, plus the client-only pending', function () {
    $client = ErpClientSource::resultValues();
    $server = array_map(fn (LicenseVerdict $verdict) => $verdict->value, LicenseVerdict::cases());
    sort($client);
    sort($server);

    expect(array_values(array_diff($client, ['pending'])))->toBe($server)
        ->and($client)->toContain('pending')
        ->and($server)->not->toContain('pending')
        ->and(ClientRules::STATUSES)->toEqualCanonicalizing($server);
});

it('shares the length limits and clock tolerances with the client', function () {
    expect(ErpClientSource::constant('MAX_KEY_LENGTH'))->toBe(ClientRules::MAX_KEY_LENGTH)
        ->and(ErpClientSource::constant('MAX_DOMAIN_LENGTH'))->toBe(ClientRules::MAX_DOMAIN_LENGTH)
        ->and(ErpClientSource::constant('MAX_PACKAGE_BYTES'))->toBe(ClientRules::MAX_PACKAGE_BYTES)
        ->and(ErpClientSource::customSkews())->toBe([ClientRules::DOWNLOAD_CLOCK_SKEW]);

    // Sunucu tarafında kabul edilen en uzun anahtar/alan adı istemcinin göndereceği sınırla aynıdır.
    $this->callLicense('check', ['key' => str_repeat('A', ClientRules::MAX_KEY_LENGTH), 'domain' => 'erp.example.test'])->assertOk();
    $this->callLicense('check', ['key' => str_repeat('A', ClientRules::MAX_KEY_LENGTH + 1), 'domain' => 'erp.example.test'])->assertStatus(422);
    // Bağlanabilir (noktalı, ayrılmış olmayan) en uzun alan adı: son etiket "example.test".
    $longDomain = fn (int $length): string => substr(str_repeat('a', $length), 0, $length - 13).'.example.test';
    $this->callLicense('check', ['key' => 'A', 'domain' => $longDomain(ClientRules::MAX_DOMAIN_LENGTH)])->assertOk();
    $this->callLicense('check', ['key' => 'A', 'domain' => $longDomain(ClientRules::MAX_DOMAIN_LENGTH + 1)])->assertStatus(422);
});

it('accepts a module request for every non-core module key the client knows', function (string $module) {
    $this->makeModule($module);

    $payload = $this->verified($this->callLicense('module/request', [...$this->bodyFor('module/request'), 'module' => $module])->assertOk()->json(), 'module/request');

    expect($payload['module'])->toBe($module);
})->with(fn () => ErpClientSource::available() ? array_values(array_diff(ErpClientSource::moduleKeys(), ['core'])) : ['unavailable']);

it('seeds sample modules only under keys the client understands', function () {
    $seeded = array_keys((new ReflectionClassConstant(CatalogSampleSeeder::class, 'MODULES'))->getValue());
    $unknown = array_values(array_diff($seeded, ErpClientSource::moduleKeys()));

    expect($unknown)->toBe([], 'Örnek katalog tohumlayıcısı ERP\'nin tanımadığı modül anahtarları üretiyor');
});
