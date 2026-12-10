<?php

namespace App\Services\Ops\Backup;

use App\Models\Ops\BackupRun;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Saklama ve rotasyon (günlük / haftalık / aylık kademeli): her tür için ayrı ayrı,
 *
 *  - günlük: yedek bulunan en yeni N günün her birinden son yedek,
 *  - haftalık: en yeni N ISO haftasının her birinden son yedek,
 *  - aylık: en yeni N ayın her birinden son yedek
 *
 * korunur; geri kalan dosyalar (ve manifestleri) silinir, kayıt `pruned` olur, satır SİLİNMEZ. Ayrıca en son başarılı
 * yedek ve en son doğrulanmış yedek HİÇBİR koşulda silinmez (en az bir geri yüklenebilir yedek her zaman kalır).
 */
class BackupRetentionService
{
    public function __construct(
        private readonly BackupSettings $settings,
        private readonly BackupStorage $storage,
    ) {}

    /**
     * Saklama süresini aşan yedekleri temizler.
     *
     * Gerçek silme, doğrulama kilidini (`RestoreVerifier::LOCK`) tutarak yapılır: süren bir doğrulamanın dosyası
     * altından silinmez ve kuyrukta bekleyen doğrulama işi budanmış kaydı `verify_failed`'a çeviremez. Dry-run
     * hiçbir şeyi değiştirmediği için kilit istemez.
     *
     * @return Collection<int, BackupRun> Silinen (dry-run'da silinecek) kayıtlar
     *
     * @throws BackupException `verify_in_progress` — doğrulama sürüyorsa (budama bir sonraki çalıştırmaya kalır)
     */
    public function prune(bool $dryRun = false): Collection
    {
        if ($dryRun) {
            return $this->collect(true);
        }

        $lock = Cache::lock(RestoreVerifier::LOCK, RestoreVerifier::LOCK_SECONDS);

        if (! $lock->get()) {
            throw BackupException::because('verify_in_progress');
        }

        try {
            return $this->collect(false);
        } finally {
            $lock->release();
        }
    }

    /** @return Collection<int, BackupRun> */
    private function collect(bool $dryRun): Collection
    {
        $pruned = new Collection;

        foreach (BackupType::cases() as $type) {
            foreach ($this->expired($type) as $run) {
                if (! $dryRun) {
                    $this->storage->delete((string) $run->file_name);
                    $run->update(['status' => BackupStatus::Pruned]);
                }

                $pruned->push($run);
            }
        }

        return $pruned;
    }

    /** @return Collection<int, BackupRun> */
    private function expired(BackupType $type): Collection
    {
        /** @var Collection<int, BackupRun> $runs */
        $runs = BackupRun::query()
            ->where('type', $type)
            ->whereIn('status', [BackupStatus::Succeeded, BackupStatus::Verified, BackupStatus::VerifyFailed])
            ->whereNotNull('file_name')
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->get();

        $retention = $this->settings->retention();
        $keep = [
            ...$this->newestPerBucket($runs, $retention['daily'], fn (BackupRun $run): string => $run->started_at->format('Y-m-d')),
            ...$this->newestPerBucket($runs, $retention['weekly'], fn (BackupRun $run): string => $run->started_at->format('o-W')),
            ...$this->newestPerBucket($runs, $retention['monthly'], fn (BackupRun $run): string => $run->started_at->format('Y-m')),
            ...$this->neverDeleted($runs),
        ];

        return $runs->reject(fn (BackupRun $run): bool => in_array($run->id, $keep, true))->values();
    }

    /**
     * Her kovanın (gün/hafta/ay) doğrulaması başarısız olmayan en yeni kaydı (hepsi başarısızsa en yenisi); en yeni
     * `$limit` kova korunur.
     *
     * @param  Collection<int, BackupRun>  $runs  En yeniden eskiye sıralı
     * @param  callable(BackupRun): string  $bucket
     * @return list<int>
     */
    private function newestPerBucket(Collection $runs, int $limit, callable $bucket): array
    {
        // Kova temsilcisi doğrulaması başarısız olmayan en yeni yedektir: bozuk yedek, sağlam olanın yerini tutmaz.
        return array_values($runs->groupBy($bucket)->take($limit)
            ->map(fn (Collection $group): int => ($group->first(fn (BackupRun $run): bool => $run->status !== BackupStatus::VerifyFailed) ?? $group->first())->id)
            ->all());
    }

    /**
     * Hiçbir koşulda silinmeyenler: en son başarılı (herhangi bir durumda dosyası sağlam) ve en son doğrulanmış yedek.
     *
     * @param  Collection<int, BackupRun>  $runs
     * @return list<int>
     */
    private function neverDeleted(Collection $runs): array
    {
        $latest = $runs->first(fn (BackupRun $run): bool => $run->status !== BackupStatus::VerifyFailed);
        $verified = $runs->first(fn (BackupRun $run): bool => $run->status === BackupStatus::Verified);

        return array_values(array_filter([$latest?->id, $verified?->id]));
    }
}
