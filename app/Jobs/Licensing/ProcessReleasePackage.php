<?php

namespace App\Jobs\Licensing;

use App\Models\LicenseRelease;
use App\Services\Licensing\Release\ReleasePublisher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Yüklenen sürüm paketini kuyrukta inceler (ZIP taraması + SHA-256): büyük paketler web isteğini ve PHP
 * zaman aşımını tüketmesin. Sonuçta sürüm `draft` (geçti) ya da `failed` (reddedildi) olur.
 * İş, ana kuyruğun `retry_after` değerinden (90 sn) uzun sürebildiğinden yedek işleriyle aynı uzun ömürlü bağlantıda
 * çalışır; aksi halde tarama bitmeden ikinci işçi işi yeniden alır ve paketi başarısız sayıp siler.
 */
final class ProcessReleasePackage implements ShouldQueue
{
    use Queueable;

    /** Büyük paketlerin taranması uzun sürebilir (saniye). */
    public int $timeout = 1800;

    public int $tries = 1;

    public function __construct(public readonly int $releaseId)
    {
        $this->onConnection((string) config('licensing.release_queue.connection'));
        $this->onQueue((string) config('licensing.release_queue.name'));
    }

    public function handle(ReleasePublisher $publisher): void
    {
        $release = LicenseRelease::query()->find($this->releaseId);

        if ($release !== null) {
            $publisher->process($release);
        }
    }

    /** İşlenemeyen paket `processing` durumunda takılı kalmaz. */
    public function failed(\Throwable $exception): void
    {
        $release = LicenseRelease::query()->find($this->releaseId);

        if ($release !== null) {
            app(ReleasePublisher::class)->markProcessingFailed($release);
        }
    }
}
