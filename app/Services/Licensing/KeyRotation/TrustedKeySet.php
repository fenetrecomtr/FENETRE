<?php

namespace App\Services\Licensing\KeyRotation;

use App\Enums\Licensing\SigningKeyStatus;
use App\Models\LicenseSigningKey;
use Illuminate\Support\Collection;

/**
 * Bir imzanın doğrulanabileceği genel anahtarlar: etkin anahtar, sıradaki anahtar ve geçiş penceresi
 * (`KeyRotationPolicy::transitionDays`) dolmamış emekli anahtarlar. Pencere dolunca eski anahtar kümeden
 * kendiliğinden çıkar; bu yüzden eski anahtarla atılmış imzaların süresi dolmadan yeniden imzalanması gerekir.
 */
final class TrustedKeySet
{
    public function __construct(private readonly KeyRotationPolicy $policy) {}

    /** @return Collection<int, LicenseSigningKey> */
    public function keys(): Collection
    {
        $windowStart = now()->subDays($this->policy->transitionDays());

        return LicenseSigningKey::query()
            ->where(fn ($query) => $query
                ->whereIn('status', [SigningKeyStatus::Active, SigningKeyStatus::Next])
                ->orWhere(fn ($retired) => $retired->where('status', SigningKeyStatus::Retired)->where('retired_at', '>=', $windowStart)))
            ->orderBy('id')
            ->get();
    }

    /** Anahtar şu anda doğrulama için güvenilir mi? */
    public function trusts(LicenseSigningKey $key): bool
    {
        return $this->keys()->contains(fn (LicenseSigningKey $trusted): bool => $trusted->is($key));
    }

    /**
     * İmzayı doğrular ve doğrulayan anahtarı döndürür; hiçbir güvenilir anahtar doğrulayamazsa null.
     * `$kid` verilirse yalnız o anahtar denenir (imzanın hangi anahtarla atıldığı kayıtlıdır).
     */
    public function verify(string $message, string $signatureBase64, ?string $kid = null): ?LicenseSigningKey
    {
        $signature = base64_decode($signatureBase64, true);

        if ($signature === false) {
            return null;
        }

        foreach ($this->keys() as $key) {
            if ($kid !== null && $key->kid !== $kid) {
                continue;
            }

            if (openssl_verify($message, $signature, $key->public_key_pem, OPENSSL_ALGO_SHA256) === 1) {
                return $key;
            }
        }

        while (openssl_error_string() !== false) {
            // OpenSSL hata kuyruğu boşaltılır; ayrıntı dışarı sızmaz.
        }

        return null;
    }
}
