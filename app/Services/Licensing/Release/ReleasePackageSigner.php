<?php

namespace App\Services\Licensing\Release;

use App\Enums\Licensing\ReleaseStatus;
use App\Models\LicenseRelease;
use App\Services\Licensing\Exceptions\SigningUnavailable;
use App\Services\Licensing\KeyRotation\TrustedKeySet;
use App\Services\Licensing\SigningKeyManager;

/**
 * Yayımlanan paketin AYRIK imzası: sürüm ve SHA-256 özeti etkin imza anahtarıyla (RSA, SHA-256) imzalanır.
 * İmza paketle birlikte sunulur (`X-Package-Signature`); paketi sunucudan bağımsız doğrulamak isteyen
 * taraf, bütünlük zincirini genel anahtarla kurabilir. Özel anahtar yalnız `SigningKeyManager` aracılığıyla okunur.
 */
final class ReleasePackageSigner
{
    public function __construct(
        private readonly SigningKeyManager $keys,
        private readonly TrustedKeySet $trusted,
    ) {}

    /** İmzalanan ileti: alan ayırıcılı, böylece cevap yükü imzalarıyla karıştırılamaz. */
    public static function message(string $version, string $sha256): string
    {
        return "license-package\n{$version}\n{$sha256}";
    }

    /**
     * Sürümün özetini etkin anahtarla imzalar.
     *
     * @return array{signature: string, kid: string}
     */
    public function sign(LicenseRelease $release): array
    {
        $key = $this->keys->activeKey();

        if ($key === null || $release->sha256 === null) {
            throw ReleaseException::because('signing_unavailable');
        }

        try {
            $private = $this->keys->privateKey($key);
        } catch (SigningUnavailable) {
            throw ReleaseException::because('signing_unavailable');
        }

        if (! openssl_sign(self::message($release->version, $release->sha256), $signature, $private, OPENSSL_ALGO_SHA256)) {
            while (openssl_error_string() !== false) {
                // Ayrıntı dışarı sızmaz.
            }

            throw ReleaseException::because('signing_unavailable');
        }

        return ['signature' => base64_encode($signature), 'kid' => $key->kid];
    }

    /** Kayıtlı imza, güvenilir anahtar kümesinden biriyle doğrulanıyor mu? */
    public function verify(LicenseRelease $release): bool
    {
        $signature = ReleaseAttributes::signature($release);

        if ($signature === null || $release->sha256 === null) {
            return false;
        }

        return $this->trusted->verify(self::message($release->version, $release->sha256), $signature, ReleaseAttributes::signatureKid($release)) !== null;
    }

    /** Sürümü etkin anahtarla yeniden imzalar ve kaydeder (rotasyon sonrası). */
    public function resign(LicenseRelease $release): void
    {
        $result = $this->sign($release);

        $release->forceFill(['signature' => $result['signature'], 'signature_kid' => $result['kid']])->save();
    }

    /**
     * Taslak ve yayındaki tüm sürümleri etkin anahtarla yeniden imzalar; imzalanan sürüm sayısını döndürür.
     * Geri çekilmiş sürümler indirilemez olduğundan atlanır.
     */
    public function resignAll(): int
    {
        $count = 0;

        LicenseRelease::query()
            ->whereIn('status', [ReleaseStatus::Draft, ReleaseStatus::Published])
            ->whereNotNull('sha256')
            ->each(function (LicenseRelease $release) use (&$count): void {
                $this->resign($release);
                $count++;
            });

        return $count;
    }
}
