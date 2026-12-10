<?php

namespace App\Services\Licensing\KeyRotation;

use App\Enums\Licensing\SigningKeyStatus;
use App\Models\LicenseSigningKey;
use App\Services\Licensing\Release\ReleaseException;
use App\Services\Licensing\Release\ReleasePackageSigner;
use App\Services\Licensing\SigningKeyManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * İmza anahtarı rotasyonunun adımları (kohort modeli):
 *
 *  1. `stage`: yeni anahtar çifti `next` olarak eklenir; ERP, yeni genel anahtarı taşıyan sürümü yayımlar.
 *  2. Lisanslar, istemcileri `min_client_version` sürümüne çıkınca otomatik `next` anahtara bağlanır.
 *  3. `complete`: `next` etkin olur, eski anahtar emekli edilir ve geçiş penceresi boyunca doğrulama güven
 *     kümesinde kalır; taslak/yayındaki paket imzaları yeni anahtarla yenilenir.
 *  4. `retire`: artık kullanılmayan anahtar emekli edilir (dosyası silinmez).
 *
 * Özel anahtar yalnız yapılandırılan dizindedir; bu sınıf anahtar içeriğini hiçbir yere yazmaz/günlüğe koymaz.
 */
final class KeyRotationService
{
    public function __construct(
        private readonly SigningKeyManager $keys,
        private readonly ReleasePackageSigner $packageSigner,
        private readonly TrustedKeySet $trusted,
        private readonly KeyRotationPolicy $policy,
    ) {}

    /** İlk (etkin) anahtarı üretir; etkin anahtar varken reddedilir (rotasyon için `stage`). */
    public function initialize(string $kid, int $bits): LicenseSigningKey
    {
        return $this->keys->generate($kid, $bits);
    }

    /** Rotasyonu başlatır: yeni anahtarı `next` olarak ekler. */
    public function stage(string $kid, int $bits, string $minClientVersion): LicenseSigningKey
    {
        if ($this->keys->activeKey() === null) {
            throw KeyRotationException::because('no_active_key');
        }

        if (LicenseSigningKey::query()->where('status', SigningKeyStatus::Next)->exists()) {
            throw KeyRotationException::because('next_exists');
        }

        return $this->keys->generate($kid, $bits, next: true, minClientVersion: $minClientVersion);
    }

    /**
     * Rotasyonu tamamlar: `next` anahtar etkin olur, eskisi emekli edilir ve paket imzaları yenilenir.
     * Henüz geçmeyen lisans varken `$force` verilmedikçe reddedilir. Tek işlemdir: imzalama başarısızsa her şey geri alınır.
     *
     * @return array{key: LicenseSigningKey, resigned: int}
     */
    public function complete(?LicenseSigningKey $next = null, bool $force = false): array
    {
        $next ??= LicenseSigningKey::query()->where('status', SigningKeyStatus::Next)->first()
            ?? throw KeyRotationException::because('no_next_key');

        // Özel dosyası kullanılamayan anahtar `force` ile bile etkinleştirilmez (tüm lisanslar imzasız kalırdı).
        if (! $this->keys->isUsable($next)) {
            throw KeyRotationException::because('next_unusable');
        }

        return DB::transaction(function () use ($next, $force): array {
            $key = $this->keys->activate($next, $force);

            try {
                $resigned = $this->packageSigner->resignAll();
            } catch (ReleaseException) {
                throw KeyRotationException::because('resign_failed');
            }

            return ['key' => $key->refresh(), 'resigned' => $resigned];
        });
    }

    /** Etkin olmayan anahtarı emekli eder (ona bağlı lisans varken reddedilir). */
    public function retire(LicenseSigningKey $key): LicenseSigningKey
    {
        if ($key->status === SigningKeyStatus::Retired) {
            throw KeyRotationException::because('already_retired');
        }

        return $this->keys->retire($key);
    }

    /**
     * Anahtarların durumu (komut ve panel için): geçiş penceresi ve rotasyon ilerlemesiyle.
     *
     * @return Collection<int, array{key: LicenseSigningKey, trusted: bool, transition_ends_at: ?Carbon, remaining_licenses: ?int, idle_licenses: ?int}>
     */
    public function overview(): Collection
    {
        // Güvenilir küme tek sorguyla bir kez alınır (anahtar başına yeniden sorgulanmaz).
        $trustedIds = $this->trusted->keys()->map(fn (LicenseSigningKey $key): mixed => $key->getKey())->all();

        return LicenseSigningKey::query()->orderBy('id')->get()->map(fn (LicenseSigningKey $key): array => [
            'key' => $key,
            'trusted' => in_array($key->getKey(), $trustedIds, true),
            'transition_ends_at' => $key->status === SigningKeyStatus::Retired ? $key->retired_at?->copy()->addDays($this->policy->transitionDays()) : null,
            'remaining_licenses' => $key->status === SigningKeyStatus::Next ? $this->keys->remainingLicenseCount($key) : null,
            'idle_licenses' => $key->status === SigningKeyStatus::Next ? $this->keys->idleLicenseCount($key) : null,
        ]);
    }
}
