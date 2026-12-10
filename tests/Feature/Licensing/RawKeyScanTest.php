<?php

use App\Models\License;
use App\Services\Licensing\LicenseTransitions;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Licensing\Update\UpdateScenario;

uses(UpdateScenario::class);

beforeEach(fn () => $this->bootScenario());
afterEach(fn () => $this->shutdownScenario());

/**
 * Metin tipli her sütunda ham değeri arar; bulunan `tablo.sütun` listesini döndürür.
 *
 * @return list<string>
 */
function columnsContaining(string $needle): array
{
    $found = [];
    $columns = DB::select("select table_name as t, column_name as c from information_schema.columns where table_schema = database() and data_type in ('char','varchar','text','tinytext','mediumtext','longtext','json')");

    foreach ($columns as $column) {
        $hit = DB::table($column->t)->where($column->c, 'like', '%'.addcslashes($needle, '%_\\').'%')->exists();

        if ($hit) {
            $found[] = $column->t.'.'.$column->c;
        }
    }

    return $found;
}

it('stores the raw license key in no column at all, only encrypted and as a digest', function () {
    $this->publishRelease('1.1.0');
    $key = $this->license->key;

    $this->answer('check', ['key' => $key, 'domain' => self::DOMAIN]);
    $this->callLicense('module/request', ['key' => $key, 'domain' => self::DOMAIN, 'module' => 'unknown_module']);
    $this->callLicense('update/check', ['key' => $key, 'domain' => self::DOMAIN, 'version' => '1.0.0']);
    $this->callLicense('update/download', ['key' => $key, 'domain' => self::DOMAIN, 'version' => '1.0.0']);
    $this->callLicense('check', ['key' => $key.'x', 'domain' => self::DOMAIN]);
    app(LicenseTransitions::class)->suspend($this->license->refresh(), 'inceleme');
    app(LicenseTransitions::class)->rotateKey($this->license->refresh());

    expect(columnsContaining($key))->toBe([])
        ->and(columnsContaining(str_replace('-', '', $key)))->toBe([]);
});

it('never lets the private key material appear in any column', function () {
    $this->answer('activate', ['key' => $this->license->key, 'domain' => self::DOMAIN]);

    expect(columnsContaining('PRIVATE KEY'))->toBe([]);
});

it('answers a bounded number of queries per call regardless of table size', function () {
    $baseline = [];

    foreach (['check', 'activate'] as $action) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->callLicense($action, ['key' => $this->license->key, 'domain' => self::DOMAIN])->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $baseline[$action] = $queries;

        expect($queries)->toBeLessThanOrEqual(30, "{$action}: {$queries} sorgu");
    }

    // Çok sayıda lisans/bağ eklemek sorgu sayısını artırmaz: aynı çağrı, satırlar eklenmeden hemen önce ölçülür.
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->callLicense('check', ['key' => $this->license->key, 'domain' => self::DOMAIN])->assertOk();
    $baseline['check'] = count(DB::getQueryLog());
    DB::disableQueryLog();

    License::factory()->count(25)->create();

    // Yeni kayıtlar önbelleği geçersiz kılabilir; ölçüm, önbelleğin yeniden ısındığı ikinci çağrıdan yapılır.
    $this->callLicense('check', ['key' => $this->license->key, 'domain' => self::DOMAIN])->assertOk();
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->callLicense('check', ['key' => $this->license->key, 'domain' => self::DOMAIN])->assertOk();
    $after = count(DB::getQueryLog());
    DB::disableQueryLog();

    // Karşılaştırma tabloya göre: ek satırlar sorgu sayısını (başlangıçtaki aynı çağrıya göre) artırmamalıdır.
    expect($after)->toBeLessThanOrEqual($baseline['check']);
});
