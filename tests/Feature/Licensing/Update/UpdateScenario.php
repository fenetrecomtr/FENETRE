<?php

namespace Tests\Feature\Licensing\Update;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseRelease;
use App\Services\Licensing\Release\ReleaseDraft;
use App\Services\Licensing\Release\ReleasePublisher;
use Tests\Feature\Licensing\Release\Support\BuildsPackages;
use Tests\Feature\Licensing\Support\ContractVerifier;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

/**
 * Güncelleme uçlarının ortak senaryosu: etkin lisans + bağlı alan adı + yayımlanmış gerçek bir paket.
 */
trait UpdateScenario
{
    use BuildsPackages, InteractsWithLicenseServer;

    protected const DOMAIN = 'Erp.EXAMPLE.test';

    protected License $license;

    protected LicenseActivation $activation;

    protected function bootScenario(): void
    {
        $this->bootLicenseServer();
        $this->bootPackages();

        $this->license = $this->makeLicense();
        $this->callLicense('activate', ['key' => $this->license->key, 'domain' => self::DOMAIN])->assertOk();
        $this->activation = $this->license->activations()->firstOrFail();
    }

    protected function shutdownScenario(): void
    {
        $this->shutdownPackages();
        $this->shutdownLicenseServer();
    }

    /** Gerçek ZIP paketiyle yayımlanmış sürüm. */
    protected function publishRelease(string $version = '1.1.0', ?ReleaseDraft $draft = null): LicenseRelease
    {
        $publisher = app(ReleasePublisher::class);
        $release = $publisher->register($version, $this->buildPackage($version), $version.'.zip', $draft ?? new ReleaseDraft);

        return $publisher->publish($release)->fresh();
    }

    /**
     * Güncelleme ucunu çağırır, imzalı zarfı sözleşme kurallarıyla doğrular ve yükü döndürür.
     *
     * @return array<string, mixed>
     */
    public function updateAnswer(string $action, string $version = '1.0.0', ?string $key = null, int $window = 86_400): array
    {
        $key ??= $this->license->key;
        $response = $this->callLicense($action, ['key' => $key, 'domain' => self::DOMAIN, 'version' => $version])->assertOk();

        return ContractVerifier::verify($response->json(), $this->signingKey->public_key_pem, $key, self::DOMAIN, $action, window: $window);
    }
}
