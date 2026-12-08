<?php

namespace Tests\Feature\Licensing\Support;

use App\Enums\Licensing\SigningKeyStatus;
use App\Models\License;
use App\Models\LicenseSigningKey;
use App\Models\Module;
use App\Models\Plan;
use App\Services\Licensing\SigningKeyManager;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * Lisans sunucusu testlerinin ortak kurulumu: geçici (proje dışı) anahtar dizini, gerçek bir RSA anahtar çifti,
 * istek yardımcıları ve sözleşme doğrulayıcısı. Anahtar çiftleri süreç başına bir kez üretilir (hız).
 * Hiçbir anahtar depoya girmez.
 */
trait InteractsWithLicenseServer
{
    /** @var array<string, array{private: string, public: string}> */
    private static array $cachedPairs = [];

    protected string $keysDirectory;

    protected LicenseSigningKey $signingKey;

    protected function bootLicenseServer(): void
    {
        $this->keysDirectory = sys_get_temp_dir().'/license-keys-'.Str::lower(Str::random(12));
        mkdir($this->keysDirectory, 0700, true);

        config([
            'licensing.signing.keys_directory' => $this->keysDirectory,
            'licensing.signing.passphrase_file' => null,
            'licensing.signing.bits' => 2048,
            // Eski testler kullanıcısız yayımlar; iki kişi kuralı kendi testlerinde açıkça açılır.
            'licensing.release.require_two_person' => false,
        ]);

        $this->signingKey = $this->installKey('test-active', SigningKeyStatus::Active);
    }

    protected function shutdownLicenseServer(): void
    {
        if (isset($this->keysDirectory) && is_dir($this->keysDirectory)) {
            File::deleteDirectory($this->keysDirectory);
        }
    }

    /** Önceden üretilmiş bir anahtar çiftini dizine 0400 yazar ve genel anahtarı veritabanına ekler. */
    protected function installKey(string $kid, SigningKeyStatus $status, ?string $minClientVersion = null): LicenseSigningKey
    {
        self::$cachedPairs[$kid] ??= $this->makePair();
        $pair = self::$cachedPairs[$kid];

        $path = $this->keysDirectory.'/'.$kid.'.pem';
        file_put_contents($path, $pair['private']);
        chmod($path, 0400);

        return LicenseSigningKey::query()->create([
            'kid' => $kid,
            'public_key_pem' => $pair['public'],
            'fingerprint' => app(SigningKeyManager::class)->fingerprint($pair['public']),
            'status' => $status,
            'min_client_version' => $minClientVersion,
            'activated_at' => $status === SigningKeyStatus::Active ? now() : null,
        ]);
    }

    /** @return array{private: string, public: string} */
    private function makePair(): array
    {
        $resource = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($resource, $private);

        return ['private' => $private, 'public' => openssl_pkey_get_details($resource)['key']];
    }

    /** Lisans API'sine JSON isteği (önek yapılandırmadan). */
    protected function callLicense(string $path, array $body, array $headers = []): TestResponse
    {
        return $this->postJson('/'.config('licensing.route_prefix').'/'.$path, $body, $headers);
    }

    /**
     * İsteği gönderir, 200 + imzalı zarfı doğrular ve doğrulanmış yükü döndürür.
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    protected function answer(string $path, array $body, ?LicenseSigningKey $verifyWith = null): array
    {
        $response = $this->callLicense($path, $body)->assertOk();

        return ContractVerifier::verify(
            $response->json(),
            ($verifyWith ?? $this->signingKey)->public_key_pem,
            $body['key'],
            $body['domain'],
            $path,
        );
    }

    /** Etkin, süresiz bir lisans üretir (plana modül bağlanabilir). */
    protected function makeLicense(array $state = []): License
    {
        return License::factory()->create($state);
    }

    protected function makeModule(string $key, bool $active = true): Module
    {
        return Module::query()->create(['key' => $key, 'name' => ['en' => $key], 'is_active' => $active]);
    }

    /** @param  list<Module>  $modules */
    protected function attachToPlan(Plan $plan, array $modules): void
    {
        $plan->modules()->syncWithoutDetaching(array_map(fn (Module $module): int => $module->getKey(), $modules));
    }
}
