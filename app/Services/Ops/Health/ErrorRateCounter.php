<?php

namespace App\Services\Ops\Health;

use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Hata düzeyindeki günlük kayıtlarının dakikalık sayacı (önbellekte; günlük dosyası taranmaz). `OpsServiceProvider`
 * her `error` ve üstü kayıtta `record()` çağırır; `ErrorRateCheck` son dakikaların toplamını okur.
 * Sayaç yazımı hata verirse sessizce yutulur: günlükleme sırasında yeni hata üretmek sonsuz döngü yaratırdı.
 */
final class ErrorRateCounter
{
    /** Dakikalık kovanın önbellekte kalma süresi (dakika); en uzun pencereden büyüktür. */
    private const BUCKET_TTL_MINUTES = 15;

    /** Yeniden giriş koruması (sayaç yazarken oluşan kayıt sayılmaz). */
    private static bool $recording = false;

    public function record(): void
    {
        if (self::$recording) {
            return;
        }

        self::$recording = true;

        try {
            $key = $this->key(now()->getTimestamp());
            Cache::add($key, 0, now()->addMinutes(self::BUCKET_TTL_MINUTES));
            Cache::increment($key);
        } catch (Throwable) {
            // Sayaç yardımcı bir ölçümdür; yazılamaması uygulamayı etkilememelidir.
        } finally {
            self::$recording = false;
        }
    }

    /** Son $minutes dakikadaki (içinde bulunulan dakika dahil) hata kaydı sayısı. */
    public function recent(int $minutes): int
    {
        $now = now()->getTimestamp();
        $total = 0;

        for ($offset = 0; $offset < $minutes; $offset++) {
            $total += (int) Cache::get($this->key($now - $offset * 60), 0);
        }

        return $total;
    }

    private function key(int $timestamp): string
    {
        return 'ops:error-rate:'.gmdate('YmdHi', $timestamp);
    }
}
