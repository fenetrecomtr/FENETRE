<?php

use App\Enums\Licensing\CheckOutcome;
use App\Enums\Licensing\LicenseStatus;
use App\Filament\Resources\Licensing\Licenses\Pages\CreateLicense;
use App\Filament\Resources\Licensing\Licenses\Pages\EditLicense;
use App\Filament\Resources\Licensing\Licenses\Pages\ListLicenses;
use App\Models\Customer;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseCheckLog;
use App\Models\LicenseModule;
use App\Models\LicenseModuleRequest;
use App\Models\Plan;
use App\Models\User;
use App\Services\Licensing\Release\ReleasePackageSigner;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Tests\Feature\Licensing\Update\UpdateScenario;
use Tests\TestCase;

/*
| Kabul: lisans sunucusu (fenetrecomtr.md §1.2, §1.3, §3.6). Her test, maddenin kendi kabul kimliğiyle başlar;
| kimlikler `tests/Acceptance/AcceptanceMatrix.php` içindeki matrisle birebir eşleşir.
*/

uses(TestCase::class, RefreshDatabase::class, UpdateScenario::class);

beforeEach(fn () => $this->bootScenario());
afterEach(fn () => $this->shutdownScenario());

/** Verilen rolle panel oturumu açar. */
function accLicenseActor(string $role = 'admin'): User
{
    $user = User::factory()->{$role}()->create();
    test()->actingAs($user);

    return $user;
}

it('[L1] generates, edits and deletes a license key from the panel', function () {
    accLicenseActor();
    $customer = Customer::create(['type' => 'organization', 'name' => 'Acceptance Org', 'locale' => 'en']);
    $plan = Plan::create(['code' => 'acc-plan', 'name' => ['en' => 'Acceptance']]);

    // Üret: anahtar sunucuda üretilir, formdan girilmez.
    Livewire::test(CreateLicense::class)
        ->fillForm(['customer_id' => $customer->getKey(), 'plan_id' => $plan->getKey(), 'max_activations' => 2])
        ->call('create')
        ->assertHasNoFormErrors();

    $license = License::query()->where('customer_id', $customer->getKey())->sole();
    expect($license->key)->not->toBeEmpty()->and($license->status)->toBe(LicenseStatus::Active);
    $originalKey = $license->key;

    // Düzenle: alanlar değişir, anahtar sabit kalır.
    Livewire::test(EditLicense::class, ['record' => $license->getRouteKey()])
        ->fillForm(['max_activations' => 4, 'notes' => 'edited'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($license->refresh()->max_activations)->toBe(4)->and($license->key)->toBe($originalKey);

    // Sil: etkin lisans silinemez; iptal edilmiş (bağsız) lisans silinebilir.
    expect(auth()->user()->can('delete', $license))->toBeFalse();
    $license->forceFill(['status' => LicenseStatus::Revoked])->save();
    expect(auth()->user()->can('delete', $license))->toBeTrue();

    $license->delete();
    expect(License::query()->find($license->getKey()))->toBeNull();
});

it('[L2] binds a license to a domain and switches it active and passive', function () {
    // Alan adına bağlama: etkinleştirme bağı oluşturur, yeniden çağrı ikinci bağ açmaz.
    expect(LicenseActivation::query()->where('license_id', $this->license->getKey())->count())->toBe(1);

    $this->answer('activate', ['key' => $this->license->key, 'domain' => self::DOMAIN]);
    expect(LicenseActivation::query()->where('license_id', $this->license->getKey())->count())->toBe(1);
    expect($this->updateAnswer('update/check')['status'])->toBe('active');

    // Pasif yapma: panel eylemiyle askıya alınır, ERP'ye "suspended" döner.
    accLicenseActor();
    Livewire::test(ListLicenses::class)
        ->callAction(TestAction::make('suspend')->table($this->license), ['status_reason' => 'acceptance'])
        ->assertHasNoActionErrors();

    expect($this->license->refresh()->status)->toBe(LicenseStatus::Suspended);
    $payload = $this->answer('check', ['key' => $this->license->key, 'domain' => self::DOMAIN]);
    expect($payload['status'])->toBe('suspended');

    // Aktif yapma: yeniden etkinleştirme bir sonraki kontrolde yansır.
    Livewire::test(ListLicenses::class)->callAction(TestAction::make('reactivate')->table($this->license));
    expect($this->answer('check', ['key' => $this->license->key, 'domain' => self::DOMAIN])['status'])->toBe('active');

    // Başka alan adı bağlı olmayan anahtarla "domain_mismatch" alır (kilit).
    expect($this->answer('check', ['key' => $this->license->key, 'domain' => 'other.example.test'])['status'])->toBe('domain_mismatch');
});

it('[L3] decides paid modules per customer through plan, grants and denies', function () {
    $hr = $this->makeModule('hr');
    $kiosk = $this->makeModule('kiosk');
    $project = $this->makeModule('project');
    $this->attachToPlan($this->license->plan, [$hr, $project]);
    LicenseModule::factory()->create(['license_id' => $this->license->getKey(), 'module_id' => $kiosk->getKey()]);
    LicenseModule::factory()->deny()->create(['license_id' => $this->license->getKey(), 'module_id' => $project->getKey()]);

    $payload = $this->answer('check', ['key' => $this->license->key, 'domain' => self::DOMAIN]);

    expect($payload['entitlements'])->toBe(['hr', 'kiosk']);

    // Modül talebi: ERP satın alma bağlantısı alır, talep yönetim paneline düşer.
    config(['licensing.defaults.purchase_url' => 'https://store.example.test/buy']);
    $request = $this->answer('module/request', ['key' => $this->license->key, 'domain' => self::DOMAIN, 'module' => 'project']);

    expect($request['url'])->toContain('module=project')
        ->and(LicenseModuleRequest::query()->where('license_id', $this->license->getKey())->count())->toBe(1);
});

it('[L4] publishes a signed update package that the client can verify end to end', function () {
    $release = $this->publishRelease('1.2.0');

    $offer = $this->updateAnswer('update/check', '1.0.0');
    expect($offer['version'])->toBe('1.2.0')->and($offer['sha256'])->toBe($release->sha256);

    $download = $this->updateAnswer('update/download', '1.0.0', window: 300);
    $response = $this->get($download['url'])->assertOk();
    $body = $response->streamedContent();

    // Paket özeti imzalı cevaptaki özetle, ayrık imza da genel anahtarla eşleşir.
    expect(hash('sha256', $body))->toBe($download['sha256'])
        ->and(openssl_verify(
            ReleasePackageSigner::message('1.2.0', $download['sha256']),
            base64_decode($response->headers->get('X-Package-Signature')),
            $this->signingKey->public_key_pem,
            OPENSSL_ALGO_SHA256,
        ))->toBe(1);

    // Bozulmuş bağlantı (imza çıkarılmış) paket vermez.
    $this->get(preg_replace('/&signature=[^&]+/', '', $download['url']))->assertForbidden();
});

it('[L5] signs every answer with RSA-SHA256 and exposes only the public key', function () {
    $response = $this->callLicense('check', ['key' => $this->license->key, 'domain' => self::DOMAIN])->assertOk();
    $envelope = $response->json();

    expect(array_keys($envelope))->toContain('payload', 'signature')
        ->and(openssl_verify($envelope['payload'], base64_decode($envelope['signature']), $this->signingKey->public_key_pem, OPENSSL_ALGO_SHA256))->toBe(1)
        ->and($this->signingKey->public_key_pem)->toContain('BEGIN PUBLIC KEY')
        ->and($response->getContent())->not->toContain('PRIVATE KEY');

    // Anahtar çifti üretimi ve denetimi komut olarak kayıtlıdır.
    expect(array_keys(Artisan::all()))->toContain('license:keys:generate', 'license:keys:check');
});

it('[L6] serves exactly the five contract endpoints and answers each one with a signed envelope', function () {
    $this->publishRelease('1.3.0');
    $this->makeModule('hr');
    $body = ['key' => $this->license->key, 'domain' => self::DOMAIN, 'version' => '1.0.0'];

    foreach (['activate', 'check', 'module/request', 'update/check', 'update/download'] as $endpoint) {
        $extra = $endpoint === 'module/request' ? ['module' => 'hr'] : [];
        $payload = $this->answer($endpoint, $body + $extra);

        expect($payload['status'])->toBe('active');
    }

    // Sözleşme uçlarına yanlış yöntemle gelen istek 405 alır.
    $this->get('/'.config('licensing.route_prefix').'/check')->assertStatus(405);
});

it('[L7] records last check time, version and failures for each installation', function () {
    // Sürümü ERP güncelleme uçlarıyla bildirir; son görülme zamanı her kontrolde yenilenir.
    $this->updateAnswer('update/check', '2.4.1');

    $activation = $this->activation->refresh();
    expect($activation->reported_version)->toBe('2.4.1')->and($activation->last_seen_at)->not->toBeNull();

    // Hatalı anahtar çağrısı denetim kaydına "invalid" olarak yazılır (hata/uyarı izlenebilir).
    $this->callLicense('check', ['key' => 'WRONG-KEY-VALUE', 'domain' => self::DOMAIN])->assertOk();

    expect(LicenseCheckLog::query()->where('outcome', CheckOutcome::Invalid)->count())->toBeGreaterThan(0)
        ->and(LicenseCheckLog::query()->where('license_id', $this->license->getKey())->count())->toBeGreaterThan(0);
});

it('[C13] keeps ERP compatibility purely HTTP: the server verifies against an independent contract implementation', function () {
    // Bağımsız doğrulayıcı (ContractVerifier) yalnız genel anahtar ve HTTP gövdesi kullanır; ERP kodu yüklenmez.
    $payload = $this->answer('check', ['key' => $this->license->key, 'domain' => self::DOMAIN]);

    $psr4 = array_keys((array) (json_decode((string) file_get_contents(base_path('composer.json')), true)['autoload']['psr-4'] ?? []));

    expect($payload)->toHaveKeys(['key_hash', 'domain', 'server_time', 'status'])
        ->and(array_filter($psr4, fn (string $namespace): bool => str_starts_with($namespace, 'Modules\\')))->toBe([]);
});
