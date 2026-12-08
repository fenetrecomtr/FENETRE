<?php

namespace App\Services\Licensing;

use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\LicenseEndpoint;
use App\Enums\Licensing\LicenseStatus;
use App\Enums\Licensing\LicenseVerdict;
use App\Models\License;
use App\Models\LicenseActivation;

/**
 * Tek karar noktası: ham anahtar + alan adı -> lisans sonucu. Tüm uç noktalar aynı öncelik sırasını paylaşır:
 *
 *  1. Anahtar yok / silinmiş / iptal edilmiş   -> invalid
 *  2. Askıda                                   -> suspended
 *  3. Süresi dolmuş                            -> expired
 *  4. activate: alan adını bağlar (slot/çakışma yoksa active, aksi halde domain_mismatch)
 *     diğerleri: alan adı için aktif bağ varsa active, yoksa domain_mismatch
 *
 * Bilinmeyen anahtar da aynı biçimde `invalid` döner; böylece anahtarın varlığı sızmaz.
 */
final class LicenseResolver
{
    public function __construct(
        private readonly LicenseKeyGenerator $keys,
        private readonly ActivationService $activations,
        private readonly LicenseOptions $options,
    ) {}

    public function resolve(string $key, string $domain, LicenseEndpoint $endpoint, RequestContext $context): Resolution
    {
        $license = License::withTrashed()->where('key_hash', $this->keys->hash($key))->first();

        if ($license === null) {
            return new Resolution(LicenseVerdict::Invalid);
        }

        if ($license->trashed() || $license->status === LicenseStatus::Revoked) {
            return new Resolution(LicenseVerdict::Invalid, $license);
        }

        if ($license->status === LicenseStatus::Suspended) {
            return new Resolution(LicenseVerdict::Suspended, $license);
        }

        if ($this->hasExpired($license)) {
            return new Resolution(LicenseVerdict::Expired, $license);
        }

        $normalized = DomainName::normalize($domain);

        $activation = $endpoint === LicenseEndpoint::Activate
            ? $this->activations->bind($license, $normalized, $context)
            : $this->activeBinding($license, $normalized);

        return $activation === null
            ? new Resolution(LicenseVerdict::DomainMismatch, $license)
            : new Resolution(LicenseVerdict::Active, $license, $activation);
    }

    private function hasExpired(License $license): bool
    {
        if ($license->expires_at === null) {
            return false;
        }

        return $license->expires_at->copy()->addDays($this->options->renewalCourtesyDays())->lte(now());
    }

    private function activeBinding(License $license, string $domain): ?LicenseActivation
    {
        return $license->activations()
            ->where('domain', $domain)
            ->where('status', ActivationStatus::Active)
            ->first();
    }
}
