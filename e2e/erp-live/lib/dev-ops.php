<?php

/*
|--------------------------------------------------------------------------
| ERP canlı doğrulaması: GELİŞTİRME lisans sunucusu tarafı işlemleri (komut satırı)
|--------------------------------------------------------------------------
| `e2e/erp-live/run-dev.sh` tarafından çağrılır; kullanım: php dev-ops.php <işlem> [argümanlar...]
| Çalışan geliştirme sunucusunun veritabanında yalnız KENDİ işaretli test verisini üretir ve siler:
|   - müşteri e-postası, plan kodu ve oluşturduğu modüller sabit işaretle (`MARKER`) tanınır;
|   - `cleanup` yalnız bu işaretli kayıtları ve onlara bağlı lisans/etkinleştirme/istek/günlük satırlarını siler;
|   - lisans anahtarı standart çıktıya yazılmaz, yalnız `--key-file` ile verilen (0600) dosyaya bırakılır.
| Üretim veritabanında çalışmayı reddeder.
*/

use App\Enums\CustomerType;
use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\LicenseStatus;
use App\Enums\Licensing\SigningKeyStatus;
use App\Models\Customer;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseRelease;
use App\Models\LicenseSigningKey;
use App\Models\Module;
use App\Models\Plan;
use App\Services\Licensing\LicenseIssuer;
use App\Services\Licensing\Release\ReleaseFiles;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if ($app->environment('production')) {
    fwrite(STDERR, "Üretim ortamında çalışmaz\n");
    exit(3);
}

const MARKER = 'erp-live-dev';
const CUSTOMER_EMAIL = 'erp-live-dev@example.test';

/** ERP sözleşmesindeki modül anahtarları (ERP `ModuleKey`); sunucu kataloğunda bu anahtarlar bulunmalıdır. */
const PLAN_MODULES = ['production', 'hr'];

/** @var list<string> $argv */
[$operation, $arguments] = [$argv[1] ?? '', array_slice($argv, 2)];
$options = [];
$positional = [];

foreach ($arguments as $argument) {
    if (preg_match('/^--([a-z-]+)=(.*)$/', $argument, $match) === 1) {
        $options[$match[1]] = $match[2];
    } else {
        $positional[] = $argument;
    }
}

$license = fn (string $publicId): License => License::query()->where('public_id', $publicId)->firstOrFail();

$output = match ($operation) {
    // Test müşterisi + planı kurar; kataloğda eksik ERP modül anahtarlarını işaretli olarak ekler (state dosyasında anılır).
    'seed' => (function () use ($options): array {
        $created = [];
        $modules = [];

        foreach (PLAN_MODULES as $key) {
            $module = Module::query()->where('key', $key)->first();

            if ($module === null) {
                $module = Module::query()->create(['key' => $key, 'name' => ['en' => MARKER.' '.$key], 'is_active' => true]);
                $created[] = $key;
            }

            $modules[] = $module->getKey();
        }

        $customer = Customer::query()->firstOrCreate(['email' => CUSTOMER_EMAIL], ['type' => CustomerType::Organization, 'name' => 'ERP Live Dev', 'locale' => 'en']);
        $plan = Plan::query()->firstOrCreate(['code' => MARKER], ['name' => ['en' => MARKER], 'is_active' => true]);
        $plan->modules()->syncWithoutDetaching($modules);

        if (isset($options['state'])) {
            file_put_contents($options['state'], json_encode(['created_modules' => $created]));
        }

        return ['customer' => $customer->public_id, 'plan' => $plan->code, 'created_modules' => $created];
    })(),

    'issue' => (function () use ($options): array {
        $customer = Customer::query()->where('email', CUSTOMER_EMAIL)->firstOrFail();
        $plan = Plan::query()->where('code', MARKER)->firstOrFail();
        $created = app(LicenseIssuer::class)->issue($customer, $plan, ['grace_days' => (int) ($options['grace'] ?? 7)]);
        file_put_contents($options['key-file'], $created->key);
        chmod($options['key-file'], 0600);

        return ['license' => $created->public_id, 'hint' => $created->key_hint];
    })(),

    'suspend', 'reactivate' => (function () use ($operation, $positional, $license): array {
        $status = $operation === 'suspend' ? LicenseStatus::Suspended : LicenseStatus::Active;
        $license($positional[0])->forceFill(['status' => $status, 'status_reason' => MARKER, 'status_changed_at' => now()])->save();

        return ['status' => $status->value];
    })(),

    // Alan adı bağını serbest bırakır (panelde "bağı sıfırla" eşdeğeri).
    'reset-binding' => (function () use ($positional, $license): array {
        $released = $license($positional[0])->activations()->where('status', ActivationStatus::Active)->update(['status' => ActivationStatus::Released, 'released_at' => now(), 'release_reason' => MARKER]);

        return ['released' => $released];
    })(),

    'dump' => (function () use ($positional, $license): array {
        $target = $license($positional[0])->load('activations');

        return [
            'status' => $target->status->value,
            'activations' => $target->activations->map(fn (LicenseActivation $a): array => ['domain' => $a->domain, 'status' => $a->status->value, 'count' => $a->activation_count, 'version' => $a->reported_version])->all(),
            'check_logs' => $target->checkLogs()->count(),
        ];
    })(),

    // Etkin imza anahtarının genel PEM'i (operatörün ERP'ye göm(me)si için ve istemci kopyasının doğrulama yolu).
    'public-key' => (function () use ($options): array {
        // Etkin anahtar yoksa en yeni anahtara düşülür (geliştirme sunucusunda anahtar henüz etkinleştirilmemiş olabilir).
        $key = LicenseSigningKey::query()->where('status', SigningKeyStatus::Active)->orderByDesc('id')->first() ?? LicenseSigningKey::query()->orderByDesc('id')->firstOrFail();
        file_put_contents($options['out'], $key->public_key_pem);

        return ['kid' => $key->kid, 'fingerprint' => $key->fingerprint];
    })(),

    // Yalnız işaretli test verisini siler (bağlı satırlar önce); katalogda önceden var olan modüllere dokunmaz.
    'cleanup' => (function () use ($options): array {
        $state = isset($options['state']) && is_file($options['state']) ? (array) json_decode((string) file_get_contents($options['state']), true) : [];
        $customer = Customer::query()->where('email', CUSTOMER_EMAIL)->first();
        $plan = Plan::query()->where('code', MARKER)->first();
        $licenseIds = $customer === null ? [] : License::query()->where('customer_id', $customer->getKey())->pluck('id')->all();
        $removed = [];

        DB::transaction(function () use ($licenseIds, $customer, $plan, $state, &$removed): void {
            // Etkinlik günlüğü yalnız bu betiğin işaretli kayıtları için temizlenir (silinen kayıtlara işaret eden artık satır kalmasın).
            $moduleIds = DB::table('modules')->whereIn('key', (array) ($state['created_modules'] ?? []))->pluck('id')->all();
            $activationIds = DB::table('license_activations')->whereIn('license_id', $licenseIds)->pluck('id')->all();
            foreach ([
                [Customer::class, $customer === null ? [] : [$customer->getKey()]],
                [Plan::class, $plan === null ? [] : [$plan->getKey()]],
                [License::class, $licenseIds],
                [LicenseActivation::class, $activationIds],
                [Module::class, $moduleIds],
            ] as [$model, $ids]) {
                $removed['activity_log'] = ($removed['activity_log'] ?? 0) + Activity::query()->where('subject_type', (new $model)->getMorphClass())->whereIn('subject_id', $ids)->delete();
            }

            foreach (['license_check_logs', 'license_module_requests', 'license_modules', 'license_activations'] as $table) {
                $removed[$table] = DB::table($table)->whereIn('license_id', $licenseIds)->delete();
            }

            $removed['support_tickets'] = $customer === null ? 0 : DB::table('support_tickets')->where('customer_id', $customer->getKey())->delete();
            // İzleme kayıtları kurulumu RESTRICT ile tutar: olay → izleyici sırasıyla önce silinir (alt tablolar CASCADE).
            $installationIds = $customer === null ? [] : DB::table('installations')->where('customer_id', $customer->getKey())->pluck('id')->all();
            $monitorIds = DB::table('monitoring_monitors')->whereIn('installation_id', $installationIds)->pluck('id')->all();
            DB::table('monitoring_monitors')->whereIn('id', $monitorIds)->update(['open_incident_id' => null]);
            $removed['monitoring_incidents'] = DB::table('monitoring_incidents')->whereIn('monitor_id', $monitorIds)->delete();
            $removed['monitoring_monitors'] = DB::table('monitoring_monitors')->whereIn('id', $monitorIds)->delete();
            $removed['installations'] = $customer === null ? 0 : DB::table('installations')->where('customer_id', $customer->getKey())->delete();
            $removed['licenses'] = DB::table('licenses')->whereIn('id', $licenseIds)->delete();
            $removed['customers'] = DB::table('customers')->where('email', CUSTOMER_EMAIL)->delete();
            $removed['plans'] = $plan === null ? 0 : DB::table('plans')->where('id', $plan->getKey())->delete();
            $removed['modules'] = DB::table('modules')->whereIn('key', (array) ($state['created_modules'] ?? []))->delete();
        });

        return ['removed' => $removed];
    })(),

    // Koşunun içe aktardığı sentetik sürümleri (kayıt + paket dosyası) siler; yalnız verilen sürüm numaraları.
    'cleanup-releases' => (function () use ($positional): array {
        $files = app(ReleaseFiles::class);
        $removed = 0;

        foreach (LicenseRelease::withTrashed()->whereIn('version', $positional)->get() as $release) {
            if ($release->package_path !== null) {
                $files->disk()->deleteDirectory(dirname($release->package_path));
            }

            DB::table('license_check_logs')->where('release_id', $release->getKey())->update(['release_id' => null]);
            $release->forceDelete();
            $removed++;
        }

        return ['removed' => $removed];
    })(),

    default => throw new InvalidArgumentException("Bilinmeyen işlem: {$operation}"),
};

echo json_encode($output, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), PHP_EOL;
