<?php

namespace App\Services\Licensing\Release;

use App\Enums\Licensing\CheckOutcome;
use App\Enums\Licensing\LicenseEndpoint;
use App\Models\License;
use App\Models\LicenseRelease;
use App\Services\Licensing\ActivationService;
use App\Services\Licensing\Answer;
use App\Services\Licensing\LicenseKeyGenerator;
use App\Services\Licensing\LicenseResolver;
use App\Services\Licensing\RequestContext;
use App\Services\Licensing\Resolution;
use App\Services\Licensing\SigningKeyManager;

/**
 * `update/check` ve `update/download` iş akışı. Lisans çözümü tek karar noktasından (`LicenseResolver`) gelir;
 * güncelleme uçları alan adı BAĞLAMAZ (yalnız `activate` bağlar). Pasif (iptal/askıda/süresi dolmuş/bağsız)
 * lisansa sürüm bilgisi VERİLMEZ: cevap yalnız durumu taşır.
 *
 * Aktif lisansta: bildirilen sürüm kaydedilir, rotasyon kohortu değerlendirilir ve uygun sürüm seçilir.
 * Yeni imza anahtarına geçiş cevap imzalanmadan ÖNCE yapılır: istemci yeni anahtarı taşıyan sürümü bildirdiği
 * için cevabı yeni anahtarla doğrular (eski anahtarla imzalı cevap tek anahtar sabitleyen istemcide reddedilirdi).
 */
final class UpdateAnswerService
{
    public function __construct(
        private readonly LicenseResolver $resolver,
        private readonly ActivationService $activations,
        private readonly ReleaseSelector $selector,
        private readonly DownloadLinkIssuer $links,
        private readonly SigningKeyManager $keys,
        private readonly LicenseKeyGenerator $hasher,
    ) {}

    /** `update/check`: sunulacak sürümün numarası, özeti ve boyutu. */
    public function check(string $key, string $domain, string $version, RequestContext $context): UpdateResult
    {
        return $this->answer(LicenseEndpoint::UpdateCheck, $key, $domain, $version, $context);
    }

    /** `update/download`: `check` alanları + kısa ömürlü imzalı indirme bağlantısı. */
    public function download(string $key, string $domain, string $version, RequestContext $context): UpdateResult
    {
        return $this->answer(LicenseEndpoint::UpdateDownload, $key, $domain, $version, $context);
    }

    private function answer(LicenseEndpoint $endpoint, string $key, string $domain, string $version, RequestContext $context): UpdateResult
    {
        $resolution = $this->resolver->resolve($key, $domain, $endpoint, $context);

        $payload = [
            'action' => $endpoint->value,
            'status' => $resolution->verdict->value,
            'key_hash' => $this->hasher->hash($key),
            'domain' => $domain,
        ];

        $release = null;

        if ($resolution->isActive()) {
            $this->recordSeen($resolution, $endpoint, $version, $context);
            $release = $this->selector->for($resolution->license, $version);

            if ($release !== null) {
                $payload = [...$payload, ...$this->releaseFields($endpoint, $resolution->license, $release)];
            }
        }

        if ($context->nonce !== null) {
            $payload['nonce'] = $context->nonce;
        }

        $outcome = CheckOutcome::from($resolution->verdict->value);

        return new UpdateResult(new Answer($payload, $outcome, $resolution->license, $resolution->activation), $release);
    }

    /** Bildirilen sürümü bağa ve lisansa yazar; sürüm yeni imza anahtarını taşıyorsa lisansı ona bağlar. */
    private function recordSeen(Resolution $resolution, LicenseEndpoint $endpoint, string $version, RequestContext $context): void
    {
        $license = $resolution->license;

        $this->activations->touchSeen($resolution->activation, $context, $endpoint, $version);

        if ($license->reported_version !== $version) {
            License::withoutTimestamps(fn () => $license->forceFill(['reported_version' => $version])->saveQuietly());
        }

        $this->keys->promoteToNextKey($license, $version);
    }

    /** @return array<string, mixed> */
    private function releaseFields(LicenseEndpoint $endpoint, License $license, LicenseRelease $release): array
    {
        $fields = [
            'version' => $release->version,
            'sha256' => $release->sha256,
            'size' => $release->package_size,
        ];

        if ($endpoint === LicenseEndpoint::UpdateDownload) {
            $link = $this->links->issue($license, $release);
            $fields['url'] = $link['url'];
            $fields['url_expires_at'] = $link['expires_at']->utc()->toIso8601String();
        }

        return $fields;
    }
}
