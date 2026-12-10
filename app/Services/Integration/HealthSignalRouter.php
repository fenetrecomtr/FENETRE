<?php

namespace App\Services\Integration;

use App\Models\Ops\HealthCheckResult;
use App\Services\Integration\Signals\SystemSignals;
use App\Services\Licensing\SigningKeyManager;
use App\Services\Ops\Health\HealthCheckKey;

/**
 * Sağlık denetimi sonuçlarını, kataloğun alana özgü sistem olaylarına çevirir. Genel "denetim başarısız" bildirimi
 * `HealthAlertNotifier`'dadır; burada kuyruk, zamanlayıcı, disk ve imzalama anahtarı denetimleri kendi (daha açıklayıcı,
 * kendi şablonlu) olaylarını da alır. Yalnız KÖTÜLEŞEN geçişlerde çalışır; aynı durumdaki tekrar sonuçlar bildirim üretmez.
 */
final class HealthSignalRouter
{
    /** Disk denetiminin uyarı / kritik eşiklerinin kullanım yüzdesi karşılığı (boş alan %15 / %5). */
    private const DISK_WARNING_USAGE = 85;

    private const DISK_CRITICAL_USAGE = 95;

    /** Kuyruk denetiminin `failed_jobs` uyarı / kritik eşikleri (24 saatte). */
    private const QUEUE_WARNING_FAILED = 1;

    private const QUEUE_CRITICAL_FAILED = 20;

    public function __construct(private readonly SystemSignals $signals, private readonly SigningKeyManager $keys) {}

    public function route(HealthCheckResult $result): void
    {
        if (! $result->status->isDegraded() || ! $this->worsened($result)) {
            return;
        }

        $dedupe = 'health-'.$result->check_key->value.'-'.$result->status->value.'-'.$result->checked_at->getTimestamp();
        $metrics = (array) $result->metrics;

        match ($result->check_key) {
            HealthCheckKey::Queue => $this->queue($result, $metrics, $dedupe),
            HealthCheckKey::Scheduler => $this->signals->schedulerStalled(now()->subSeconds((int) ($metrics['last_run_age_seconds'] ?? 0))->toDateTimeString(), $dedupe),
            HealthCheckKey::DiskSpace => $this->signals->diskSpaceLow(
                round(100 - (float) ($metrics['free_percent'] ?? 0), 1),
                $result->status->severity() >= 2 ? self::DISK_CRITICAL_USAGE : self::DISK_WARNING_USAGE,
                $dedupe,
            ),
            HealthCheckKey::SigningKeys => $this->signingKeys($result, $metrics, $dedupe),
            HealthCheckKey::SigningKeyFiles => $this->signals->signingKeyCheckFailed($this->fingerprint(), $result->message(), $dedupe),
            default => null,
        };
    }

    /** @param  array<string, mixed>  $metrics */
    private function queue(HealthCheckResult $result, array $metrics, string $dedupe): void
    {
        if (! in_array($result->message_code, ['many_failed', 'failed_jobs'], true)) {
            return;
        }

        $this->signals->queueFailuresHigh(
            (int) ($metrics['failed_24h'] ?? 0),
            $result->message_code === 'many_failed' ? self::QUEUE_CRITICAL_FAILED : self::QUEUE_WARNING_FAILED,
            $dedupe,
        );
    }

    /** @param  array<string, mixed>  $metrics */
    private function signingKeys(HealthCheckResult $result, array $metrics, string $dedupe): void
    {
        if ($result->message_code === 'rotation_due') {
            // Rotasyon eşik aşıldığında bildirilir; bu yüzden "kalan gün" değil anahtarın kullanım yaşı iletilir.
            $this->signals->signingKeyRotationDue($this->fingerprint(), (int) ($metrics['key_age_days'] ?? 0), $dedupe);

            return;
        }

        $this->signals->signingKeyCheckFailed($this->fingerprint(), $result->message(), $dedupe);
    }

    /** Etkin anahtarın parmak izi; etkin anahtar yoksa (en sık sebep) tire. */
    private function fingerprint(): string
    {
        $key = $this->keys->activeKey();

        return $key === null ? '-' : $key->fingerprint;
    }

    /** Önceki sonuca göre durum kötüleşti mi (ilk sonuç da kötüleşme sayılır). */
    private function worsened(HealthCheckResult $result): bool
    {
        $previous = HealthCheckResult::query()
            ->where('check_key', $result->check_key)
            ->where('id', '<', $result->getKey())
            ->latest('id')
            ->first();

        return $previous === null || $result->status->severity() > $previous->status->severity();
    }
}
