<?php

/*
|--------------------------------------------------------------------------
| ERP canlı doğrulaması: lisans sunucusu tarafı işlemleri (komut satırı)
|--------------------------------------------------------------------------
| `e2e/erp-live/run.sh` tarafından çağrılır; kullanım: php server-ops.php <işlem> [argümanlar...]
| Uygulamayı ortam değişkenleriyle verilen (izole test) veritabanında açar ve JSON yazar. Lisans anahtarı hiçbir
| zaman standart çıktıya yazılmaz: `issue` anahtarı yalnızca `--key-file` ile verilen (0600) dosyaya bırakır.
| Yalnızca `_testing` ile biten bir veritabanında çalışır (TestSafety).
*/

use App\Enums\CustomerType;
use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\LicenseStatus;
use App\Enums\Licensing\ModuleGrantEffect;
use App\Models\Customer;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseModule;
use App\Models\LicenseSigningKey;
use App\Models\Module;
use App\Models\Plan;
use App\Services\Licensing\LicenseIssuer;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\Support\TestSafety;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    TestSafety::assertTestDatabase((string) DB::connection()->getDatabaseName());
} catch (RuntimeException $exception) {
    // Uygulama bootstrap sonrası yakalanmamış istisnalar çıkış kodunu 0 bırakabilir: korumayı açıkça başarısız kapatır.
    fwrite(STDERR, $exception->getMessage().PHP_EOL);
    exit(3);
}

/** @var list<string> $argv */
[$operation, $arguments] = [$argv[1] ?? '', array_slice($argv, 2)];

/** Seçenekleri (`--ad=değer`) ve konum argümanlarını ayırır. */
$options = [];
$positional = [];

foreach ($arguments as $argument) {
    if (preg_match('/^--([a-z-]+)=(.*)$/', $argument, $match) === 1) {
        $options[$match[1]] = $match[2];
    } else {
        $positional[] = $argument;
    }
}

/** Anahtar özetinden (`public_id`) lisansı bulur. */
$license = fn (string $publicId): License => License::query()->where('public_id', $publicId)->firstOrFail();

$output = match ($operation) {
    // Müşteri + plan (production, hr modülleri) + sistemdeki ücretli modüller.
    'seed' => (function (): array {
        $customer = Customer::query()->firstOrCreate(['email' => 'erp-live@example.test'], ['type' => CustomerType::Organization, 'name' => 'ERP Live Test', 'locale' => 'en']);
        $modules = collect(['production', 'service_field', 'hr', 'accounting', 'automation', 'project', 'kiosk', 'comms_plus', 'measurement', 'tr_compliance', 'core'])
            ->mapWithKeys(fn (string $key): array => [$key => Module::query()->firstOrCreate(['key' => $key], ['name' => ['en' => $key], 'is_active' => true])]);
        $plan = Plan::query()->firstOrCreate(['code' => 'erp-live'], ['name' => ['en' => 'ERP Live'], 'is_active' => true]);
        $plan->modules()->syncWithoutDetaching([$modules['production']->getKey(), $modules['hr']->getKey()]);

        return ['customer' => $customer->public_id, 'plan' => $plan->code];
    })(),

    // Yeni lisans üretir; ham anahtar yalnızca --key-file dosyasına yazılır.
    'issue' => (function () use ($options): array {
        $customer = Customer::query()->where('email', 'erp-live@example.test')->firstOrFail();
        $plan = Plan::query()->where('code', 'erp-live')->firstOrFail();
        $attributes = array_filter(['grace_days' => isset($options['grace']) ? (int) $options['grace'] : null, 'max_activations' => isset($options['max']) ? (int) $options['max'] : null], fn ($v): bool => $v !== null);
        $created = app(LicenseIssuer::class)->issue($customer, $plan, $attributes);
        file_put_contents($options['key-file'], $created->key);
        chmod($options['key-file'], 0600);

        return ['license' => $created->public_id, 'hint' => $created->key_hint];
    })(),

    'grant', 'deny' => (function () use ($operation, $positional, $license): array {
        $target = $license($positional[0]);
        $module = Module::query()->where('key', $positional[1])->firstOrFail();
        $effect = $operation === 'grant' ? ModuleGrantEffect::Grant : ModuleGrantEffect::Deny;
        LicenseModule::query()->updateOrCreate(['license_id' => $target->getKey(), 'module_id' => $module->getKey()], ['effect' => $effect, 'reason' => 'erp-live', 'source' => 'manual']);

        return ['module' => $positional[1], 'effect' => $effect->value];
    })(),

    // Lisansa elle eklenen istisnayı kaldırır (plan modülü kalır).
    'clear-exception' => (function () use ($positional, $license): array {
        $target = $license($positional[0]);
        $count = LicenseModule::query()->where('license_id', $target->getKey())->whereHas('module', fn ($q) => $q->where('key', $positional[1]))->delete();

        return ['deleted' => $count];
    })(),

    'suspend', 'revoke', 'reactivate' => (function () use ($operation, $positional, $license): array {
        $target = $license($positional[0]);
        $status = match ($operation) {
            'suspend' => LicenseStatus::Suspended,
            'revoke' => LicenseStatus::Revoked,
            default => LicenseStatus::Active,
        };
        $target->forceFill(['status' => $status, 'status_reason' => 'erp-live', 'status_changed_at' => now()])->save();

        return ['status' => $status->value];
    })(),

    // Alan adı bağını serbest bırakır (panelde "bağı sıfırla" eşdeğeri).
    'reset-binding' => (function () use ($positional, $license): array {
        $target = $license($positional[0]);
        $count = $target->activations()->where('status', ActivationStatus::Active)->update(['status' => ActivationStatus::Released, 'released_at' => now(), 'release_reason' => 'erp-live']);

        return ['released' => $count];
    })(),

    // Panel/izleme görünümü için lisans özeti (anahtar yok).
    'dump' => (function () use ($positional, $license): array {
        $target = $license($positional[0]);
        $target->load('activations');

        return [
            'status' => $target->status->value,
            'last_check_verdict' => $target->last_check_verdict?->value,
            'activations' => $target->activations->map(fn (LicenseActivation $a): array => ['domain' => $a->domain, 'status' => $a->status->value, 'count' => $a->activation_count, 'version' => $a->reported_version, 'installation_id' => $a->installation_id])->all(),
            'check_logs' => $target->checkLogs()->count(),
            'installations' => DB::table('installations')->count(),
            'support_tickets' => DB::table('support_tickets')->count(),
            'monitors' => DB::table('monitoring_monitors')->count(),
        ];
    })(),

    // Etkin imza anahtarının genel PEM'ini dosyaya yazar (ERP kopyasının LICENSE_PUBLIC_KEY_PATH'i).
    'public-key' => (function () use ($options): array {
        $key = LicenseSigningKey::query()->orderByDesc('id')->firstOrFail();
        file_put_contents($options['out'], $key->public_key_pem);

        return ['kid' => $key->kid, 'fingerprint' => $key->fingerprint];
    })(),

    default => throw new InvalidArgumentException("Bilinmeyen işlem: {$operation}"),
};

echo json_encode($output, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), PHP_EOL;
