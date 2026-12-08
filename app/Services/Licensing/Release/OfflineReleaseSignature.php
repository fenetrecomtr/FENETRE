<?php

namespace App\Services\Licensing\Release;

use App\Models\LicenseRelease;

/**
 * Sürümün ÇEVRİMDIŞI imzası: panelden ve lisans cevabı anahtarından bağımsız, operatörün çevrimdışı tuttuğu
 * ayrı bir sürüm anahtarıyla atılan ayrık imza (RSA, SHA-256). Panel yalnız GENEL anahtarı (dosya yolu
 * `licensing.release.verification_key_file`) ve imzayı saklar; özel anahtar bu sunucuda bulunmaz. Böylece
 * sunucuyu/paneli ele geçiren, tek başına yayımlanabilir bir paket üretemez.
 */
final class OfflineReleaseSignature
{
    /** Çevrimdışı imzalanacak ileti: sürüm ve paket özeti (alan ayırıcılı; sunucu imza iletisinden farklıdır). */
    public static function message(string $version, string $sha256): string
    {
        return "release-offline\n{$version}\n{$sha256}";
    }

    /** Doğrulama anahtarı yapılandırılmış ve okunabilir mi? */
    public function isConfigured(): bool
    {
        return $this->publicKey() !== null;
    }

    /**
     * İmzayı doğrular ve geçerliyse sürüme kaydeder (doğrulama anı ile birlikte).
     *
     * @throws ReleaseException İmza biçimi/anahtarı geçersizse ya da doğrulanamazsa.
     */
    public function attach(LicenseRelease $release, string $base64Signature): void
    {
        $public = $this->publicKey();

        if ($public === null) {
            throw ReleaseException::because('offline_key_missing');
        }

        $signature = base64_decode(trim($base64Signature), true);

        if ($release->sha256 === null || $signature === false || $signature === '') {
            throw ReleaseException::because('offline_signature_invalid');
        }

        $valid = openssl_verify(self::message($release->version, $release->sha256), $signature, $public, OPENSSL_ALGO_SHA256) === 1;

        while (openssl_error_string() !== false) {
            // OpenSSL ayrıntısı dışarı sızmaz.
        }

        if (! $valid) {
            throw ReleaseException::because('offline_signature_invalid');
        }

        $release->forceFill([
            'offline_signature' => base64_encode($signature),
            'offline_signature_verified_at' => now(),
        ])->save();
    }

    /** Sürümde doğrulanmış çevrimdışı imza var mı? */
    public static function isVerified(LicenseRelease $release): bool
    {
        return $release->getAttribute('offline_signature_verified_at') !== null;
    }

    private function publicKey(): ?\OpenSSLAsymmetricKey
    {
        $file = config('licensing.release.verification_key_file');

        if (! is_string($file) || $file === '' || ! is_readable($file)) {
            return null;
        }

        $key = openssl_pkey_get_public((string) file_get_contents($file));

        return $key === false ? null : $key;
    }
}
