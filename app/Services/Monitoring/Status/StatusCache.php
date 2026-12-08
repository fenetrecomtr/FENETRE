<?php

namespace App\Services\Monitoring\Status;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Halka açık sayfanın önbelleği. Anahtarlar bir "sürüm" sayısını içerir; bileşen, olay ya da bakım değişince sürüm
 * artar ve eski girdiler kendiliğinden erişilmez olur (tek tek silmek gerekmez). Süre dolumu ek güvence verir.
 */
final class StatusCache
{
    private const VERSION_KEY = 'monitoring:status:version';

    /** Bir girdinin en uzun ömrü (saniye); `Cache-Control: max-age` ile aynıdır. */
    public const TTL_SECONDS = 30;

    /** Tüm sayfa girdilerini geçersiz kılar. */
    public function bump(): void
    {
        Cache::forever(self::VERSION_KEY, $this->version() + 1);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function remember(string $name, Closure $callback): mixed
    {
        return Cache::remember("monitoring:status:{$this->version()}:{$name}", self::TTL_SECONDS, $callback);
    }

    private function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
