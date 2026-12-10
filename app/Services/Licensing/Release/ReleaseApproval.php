<?php

namespace App\Services\Licensing\Release;

use App\Auth\Permission;
use App\Models\LicenseRelease;
use App\Models\User;

/**
 * İki kişi kuralı (paket yayını): paketi yükleyen (yeniden yükleyen dahil: `created_by` her yüklemede son yükleyene
 * çekilir) kullanıcı kendi paketini yayımlayamaz.
 *
 * `licensing.release.require_two_person` AÇIKKEN (varsayılan) kural kesindir: ikinci yetkili hesap olmasa bile
 * yükleyen yayımlayamaz, komut satırından (kullanıcısız) yayımlama da yalnız paketin doğrulanmış ÇEVRİMDIŞI imzası
 * varsa yapılır; tek yönetici kurulumunun çıkış yolu da budur. KAPALIYKEN kural eskisi gibidir: yayımlama yetkili
 * başka aktif hesap varsa uygulanır, tek yetkili hesap varsa gevşer.
 *
 * Kural `Gate::before` ile politikayı aşabilen Sahip rolü için de geçerli olmalıdır; bu yüzden hem politika/eylem hem
 * yayımlama hattı bu sınıfı doğrudan çağırır.
 */
final class ReleaseApproval
{
    /** Kullanıcı bu taslağı kendi yüklediği için yayımlayamaz mı? */
    public function forbidsSelfApproval(User $user, LicenseRelease $release): bool
    {
        if (OfflineReleaseSignature::isVerified($release)) {
            return false;
        }

        if ($release->created_by === null || $release->created_by !== $user->getKey()) {
            return false;
        }

        return $this->requiresTwoPerson() || $this->anotherPublisherExists($user);
    }

    /**
     * Yayımlama hattının tek kapısı: kural ihlalinde `ReleaseException` fırlatır.
     *
     * @throws ReleaseException
     */
    public function assertMayPublish(?User $user, LicenseRelease $release): void
    {
        if (OfflineReleaseSignature::isVerified($release)) {
            return;
        }

        if ($user === null) {
            if ($this->requiresTwoPerson()) {
                throw ReleaseException::because('offline_signature_required');
            }

            return;
        }

        // Yükleyeni bilinmeyen paket (komut satırından içe aktarılmış) iki kişi kuralını web'den aşamaz.
        if ($release->created_by === null && $this->requiresTwoPerson()) {
            throw ReleaseException::because('offline_signature_required');
        }

        if ($this->forbidsSelfApproval($user, $release)) {
            throw ReleaseException::because('self_approval');
        }
    }

    private function requiresTwoPerson(): bool
    {
        return (bool) config('licensing.release.require_two_person', true);
    }

    private function anotherPublisherExists(User $user): bool
    {
        return User::query()
            ->where('is_active', true)
            ->whereKeyNot($user->getKey())
            ->get()
            ->contains(fn (User $other): bool => $other->hasPermission(Permission::ReleasesPublish));
    }
}
