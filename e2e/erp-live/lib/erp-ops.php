<?php

/*
|--------------------------------------------------------------------------
| ERP kopyası tarafı işlemleri (komut satırı)
|--------------------------------------------------------------------------
| Kullanım: php erp-ops.php <ERP kopyası kök yolu> <işlem> [argümanlar...]
| ERP'nin KENDİ istemci sınıflarını (LicenseClient, LicenseGate, ModuleManager) ERP kopyasının kendi yolundan çalıştırır;
| hiçbir ERP sınıfı bu projeye alınmaz. Lisans anahtarı yalnızca `--key-file` ile verilen dosyadan okunur ve çıktıya yazılmaz.
| Güvence: kopyanın veritabanı adı `erp_copy_` ile başlamıyorsa ya da SQLite dosyası kopyanın kök dizininde değilse
| (`run-dev.sh` kipi) hiçbir işlem yapılmaz.
*/

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Contracts\Licensing\LicenseClient;
use Modules\Core\Enums\ModuleKey;
use Modules\Core\Models\LicenseCacheEntry;
use Modules\Core\Services\Licensing\LicenseGate;
use Modules\Core\Services\System\ModuleManager;

/** @var list<string> $argv */
$root = rtrim((string) ($argv[1] ?? ''), '/');
$operation = (string) ($argv[2] ?? '');
$arguments = array_slice($argv, 3);

if ($root === '' || ! is_file("{$root}/artisan")) {
    fwrite(STDERR, "ERP kopyası kök yolu geçersiz\n");
    exit(2);
}

require "{$root}/vendor/autoload.php";

$app = require "{$root}/bootstrap/app.php";
$app->make(Kernel::class)->bootstrap();

$databaseName = (string) DB::connection()->getDatabaseName();
$insideCopy = DB::connection()->getDriverName() === 'sqlite' && str_starts_with((string) realpath($databaseName), (string) realpath($root).'/');

if (! str_starts_with($databaseName, 'erp_copy_') && ! $insideCopy) {
    fwrite(STDERR, "Güvenlik: ERP kopyası veritabanı adı erp_copy_ ile başlamalı (ya da SQLite dosyası kopyada olmalı)\n");
    exit(3);
}

$options = [];
$positional = [];

foreach ($arguments as $argument) {
    if (preg_match('/^--([a-z-]+)=(.*)$/', $argument, $match) === 1) {
        $options[$match[1]] = $match[2];
    } else {
        $positional[] = $argument;
    }
}

/** Anahtar dosyasından anahtarı okur (çıktıya yazılmaz). */
$key = fn (): string => trim((string) file_get_contents($options['key-file']));

/** Önbellek kaydının görünümü (anahtar yok). */
$entry = function (): ?array {
    $row = LicenseCacheEntry::query()->first();

    return $row === null ? null : [
        'status' => $row->status->value,
        'domain' => $row->domain,
        'entitlements' => array_values((array) $row->entitlements),
        'check_failed' => $row->check_failed_at !== null,
        'grace_ends_at' => $row->grace_ends_at?->toIso8601String(),
        'expires_at' => $row->expires_at?->toIso8601String(),
        'last_success_at' => $row->last_success_at?->toIso8601String(),
    ];
};

$output = match ($operation) {
    'activate' => (function () use ($app, $positional, $key, $entry): array {
        $result = $app->make(LicenseClient::class)->activate($key(), $positional[0]);

        return ['result' => $result->value, 'cache' => $entry()];
    })(),

    'check' => (function () use ($app, $entry): array {
        $status = $app->make(LicenseClient::class)->check();

        return ['result' => $status->status->value, 'entitled' => $status->entitlements, 'cache' => $entry()];
    })(),

    // Kapıdan görünen durum (kilit/etkin) ve "Modüller" sayfasının veri kaynağı.
    'state' => (function () use ($app, $entry): array {
        $app->make(LicenseGate::class)->forget();

        return [
            'entitled' => $app->make(LicenseGate::class)->entitled(),
            'held' => $app->make(LicenseGate::class)->isHeld(),
            'modules' => collect($app->make(ModuleManager::class)->overview())->mapWithKeys(fn (array $m): array => [$m['key'] => $m['state']])->all(),
            'cache' => $entry(),
            'license_rows' => DB::table('licenses')->count(),
            'notifications' => Schema::hasTable('notifications') ? DB::table('notifications')->count() : null,
            'users' => DB::table('users')->count(),
        ];
    })(),

    // Zamanı ileri alma: saklanan tüm zaman damgaları N gün geri çekilir ("N gün geçti" eşdeğeri).
    'time-forward' => (function () use ($positional, $entry): array {
        $days = (int) $positional[0];
        $row = LicenseCacheEntry::query()->firstOrFail();

        foreach (['last_checked_at', 'last_success_at', 'check_failed_at', 'grace_ends_at', 'expires_at'] as $column) {
            if ($row->{$column} !== null) {
                $row->{$column} = $row->{$column}->subDays($days);
            }
        }

        $row->save();

        return ['cache' => $entry()];
    })(),

    'latest-version' => ['latest' => $app->make(LicenseClient::class)->latestVersion()],

    'request-module' => ['url_host' => parse_url((string) $app->make(LicenseClient::class)->requestModule(ModuleKey::from($positional[0])), PHP_URL_HOST)],

    default => throw new InvalidArgumentException("Bilinmeyen işlem: {$operation}"),
};

echo json_encode($output, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), PHP_EOL;
