<?php

namespace App\Services\Licensing\Release;

use App\Enums\Licensing\ReleaseStatus;
use App\Jobs\Licensing\ProcessReleasePackage;
use App\Models\LicenseRelease;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Sürüm yayın hattı: paket kaydı (yükleme + inceleme + SHA-256), imzalı yayımlama ve geri çekme.
 *
 * Yaşam döngüsü: `register` -> `processing` -> (`process`) `draft` (ya da `failed`) -> `publish` -> `published` -> `withdraw` -> `withdrawn`.
 * Yayımlanmış sürümün sürümü, paketi ve özeti değişmez; hatalı yayın geri çekilir ve yeni sürüm yayımlanır.
 * Sunucu paketi hiçbir zaman çıkarmaz/çalıştırmaz (bkz. `ReleasePackageInspector`).
 */
final class ReleasePublisher
{
    private const MAX_NOTES_LENGTH = 2000;

    private const MAX_CHANGELOG_LENGTH = 20000;

    private const MAX_REASON_LENGTH = 255;

    public function __construct(
        private readonly ReleaseFiles $files,
        private readonly ReleasePackageInspector $inspector,
        private readonly ReleasePackageSigner $signer,
        private readonly ReleaseApproval $approval,
    ) {}

    /**
     * Paketi özel diske kaydeder ve sürüm kaydını `processing` olarak oluşturur; inceleme + SHA-256 kuyruktaki
     * `ProcessReleasePackage` işinde yapılır (`process`). İnceleme geçerse `draft`, geçmezse `failed` olur
     * (başarısız paket diskte tutulmaz). Aynı sürümün taslağı/başarısızı varsa yeni yükleme onun yerine geçer;
     * yerine geçen kayıt yeni yükleyene devredilir (`created_by`), böylece iki kişi kuralı atlatılamaz, ve önceki
     * çevrimdışı imza düşer. Eski dosya, yenisi yazıldıktan SONRA silinir.
     *
     * @param  ?string  $originalName  Yüklenen dosyanın özgün adı (güvenliyse korunur).
     */
    public function register(string $version, string $sourcePath, ?string $originalName, ReleaseDraft $draft = new ReleaseDraft): LicenseRelease
    {
        $this->validate($version, $draft);

        if (! is_file($sourcePath) || ! is_readable($sourcePath)) {
            throw ReleaseException::because('file_missing');
        }

        $release = $this->replaceableRelease($version);
        $previousPath = $release->package_path;
        $relative = $this->files->store($version, $sourcePath, $originalName);

        $release = DB::transaction(function () use ($release, $version, $draft, $relative): LicenseRelease {
            $release->forceFill([
                'version' => $version,
                'status' => ReleaseStatus::Processing,
                'min_from_version' => $draft->minFromVersion,
                'release_notes' => $draft->releaseNotes,
                'package_path' => $relative,
                'package_size' => null,
                'sha256' => null,
                'signature' => null,
                'signature_kid' => null,
                'offline_signature' => null,
                'offline_signature_verified_at' => null,
                'inspection' => null,
                'failure_reason' => null,
                'published_at' => null,
                'withdrawn_at' => null,
                'withdrawn_reason' => null,
                'created_by' => auth()->id(),
                'rollout_percent' => $draft->rolloutPercent,
                ...ReleaseAttributes::columns($draft->channel, $draft->changelog),
            ])->save();

            return $release;
        });

        if ($previousPath !== null && $previousPath !== $relative) {
            $this->files->disk()->delete($previousPath);
        }

        ProcessReleasePackage::dispatch($release->getKey())->afterCommit();

        return $release->refresh();
    }

    /** Paketi inceler ve sürümü `draft` ya da `failed` yapar (kuyruk işinin gövdesi; yinelenmesi zararsızdır). */
    public function process(LicenseRelease $release): LicenseRelease
    {
        if ($release->status !== ReleaseStatus::Processing) {
            return $release;
        }

        if (! $this->files->exists($release)) {
            return $this->markProcessingFailed($release);
        }

        $inspection = $this->inspector->inspect($this->files->absolutePath((string) $release->package_path), $release->version);
        $relative = $release->package_path;

        if (! $inspection->passed()) {
            $this->files->disk()->delete((string) $relative);
            $relative = null;
        }

        $release->forceFill([
            'status' => $inspection->passed() ? ReleaseStatus::Draft : ReleaseStatus::Failed,
            'package_path' => $relative,
            'package_size' => $inspection->size,
            'sha256' => $inspection->sha256,
            'inspection' => $inspection->toArray(),
            'failure_reason' => $inspection->failureCode(),
        ])->save();

        return $release;
    }

    /** İncelenemeyen (işi çöken ya da dosyası kaybolan) paketi `failed` yapar. */
    public function markProcessingFailed(LicenseRelease $release): LicenseRelease
    {
        if ($release->status === ReleaseStatus::Processing) {
            $this->files->delete($release);
            $release->forceFill(['status' => ReleaseStatus::Failed, 'package_path' => null, 'failure_reason' => 'processing_failed'])->save();
        }

        return $release;
    }

    /**
     * Taslak sürümü yayımlar: iki kişi kuralı denetlenir, paketin özeti diskten yeniden doğrulanır, etkin anahtarla
     * imzalanır. İmzalama (anahtar yok/okunamıyor) başarısızsa hiçbir şey yayımlanmaz.
     *
     * @param  ?User  $by  Yayımlayan kullanıcı; boşsa oturumdaki kullanıcı (komut satırında yok).
     */
    public function publish(LicenseRelease $release, ?User $by = null): LicenseRelease
    {
        if ($release->status !== ReleaseStatus::Draft) {
            throw ReleaseException::because('not_draft');
        }

        $this->approval->assertMayPublish($by ?? auth()->user(), $release);

        if (! $this->files->exists($release)) {
            throw ReleaseException::because('package_missing');
        }

        $actual = hash_file('sha256', $this->files->absolutePath((string) $release->package_path));

        if ($actual === false || ! hash_equals((string) $release->sha256, $actual)) {
            throw ReleaseException::because('hash_changed');
        }

        $signed = $this->signer->sign($release);

        $release->forceFill([
            'status' => ReleaseStatus::Published,
            'published_at' => now(),
            'signature' => $signed['signature'],
            'signature_kid' => $signed['kid'],
        ])->save();

        return $release;
    }

    /** Yayındaki sürümü geri çeker: yeni güncelleme sunulmaz, verilmiş bağlantılar paket uçunda düşer. */
    public function withdraw(LicenseRelease $release, string $reason): LicenseRelease
    {
        if ($release->status !== ReleaseStatus::Published) {
            throw ReleaseException::because('not_published');
        }

        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > self::MAX_REASON_LENGTH) {
            throw ReleaseException::because('reason_invalid', ['max' => self::MAX_REASON_LENGTH]);
        }

        $release->forceFill([
            'status' => ReleaseStatus::Withdrawn,
            'withdrawn_at' => now(),
            'withdrawn_reason' => $reason,
        ])->save();

        return $release;
    }

    /** Taslak ya da başarısız sürümü ve paketini siler. Yayımlanmış/geri çekilmiş sürüm silinemez. */
    public function discard(LicenseRelease $release): void
    {
        if (! in_array($release->status, [ReleaseStatus::Draft, ReleaseStatus::Failed], true)) {
            throw ReleaseException::because('not_discardable');
        }

        $this->files->delete($release);
        $release->delete();
    }

    /** Aynı sürüm için yeniden yüklenebilen kayıt (taslak/başarısız) ya da yeni kayıt; diğer durumlarda reddeder. */
    private function replaceableRelease(string $version): LicenseRelease
    {
        $existing = LicenseRelease::withTrashed()->where('version', $version)->first();

        if ($existing === null) {
            return new LicenseRelease;
        }

        if ($existing->trashed() || ! in_array($existing->status, [ReleaseStatus::Draft, ReleaseStatus::Failed, ReleaseStatus::Processing], true)) {
            throw ReleaseException::because('version_taken');
        }

        return $existing;
    }

    private function validate(string $version, ReleaseDraft $draft): void
    {
        if (! ReleaseVersion::isValid($version)) {
            throw ReleaseException::because('version_invalid');
        }

        if ($draft->minFromVersion !== null && (! ReleaseVersion::isValid($draft->minFromVersion) || version_compare($draft->minFromVersion, $version, '>='))) {
            throw ReleaseException::because('min_from_invalid');
        }

        if ($draft->releaseNotes !== null && mb_strlen($draft->releaseNotes) > self::MAX_NOTES_LENGTH) {
            throw ReleaseException::because('notes_too_long', ['max' => self::MAX_NOTES_LENGTH]);
        }

        if ($draft->rolloutPercent < 1 || $draft->rolloutPercent > 100) {
            throw ReleaseException::because('rollout_invalid');
        }

        foreach ($draft->changelog as $locale => $text) {
            if (! array_key_exists($locale, (array) config('locales.supported'))) {
                throw ReleaseException::because('changelog_locale', ['locale' => (string) $locale]);
            }

            if (mb_strlen($text) > self::MAX_CHANGELOG_LENGTH) {
                throw ReleaseException::because('changelog_too_long', ['max' => self::MAX_CHANGELOG_LENGTH]);
            }
        }
    }
}
