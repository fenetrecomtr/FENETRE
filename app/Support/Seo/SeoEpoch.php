<?php

namespace App\Support\Seo;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * SEO/GEO çıktılarının tek sürüm sayacı.
 *
 * Çıktıya girdi olan her şey (planlar, modüller, fiyatlar, metin dosyaları, genel ve SEO ayarları) değişince
 * sayaç artar; üretilmiş gövdelerin önbellek anahtarı sayacı içerir. Böylece önbellek isabeti tek bir
 * okumayla çözülür, elle temizleme gerekmez. Sayaç istek başına bir kez okunur (`SeoEpochMemo`; `bump()` kopyayı da günceller).
 * Sayacın son artış anı `Last-Modified` başlığının kaynağıdır.
 */
final class SeoEpoch
{
    private const COUNTER_KEY = 'seo:epoch';

    private const CHANGED_AT_KEY = 'seo:epoch:changed-at';

    /** Geçerli sayaç değeri. */
    public static function current(): int
    {
        $memo = app(SeoEpochMemo::class);

        return $memo->value ??= (int) Cache::get(self::COUNTER_KEY, 0);
    }

    /** Sayacı artırır ve değişiklik anını kaydeder. */
    public static function bump(): int
    {
        Cache::add(self::COUNTER_KEY, 0);

        $value = (int) Cache::increment(self::COUNTER_KEY);

        Cache::forever(self::CHANGED_AT_KEY, now()->getTimestamp());

        app(SeoEpochMemo::class)->value = $value;

        return $value;
    }

    /** Girdilerin son değiştiği an; hiç kaydedilmemişse (önbellek boşsa) şimdi olarak sabitlenir. */
    public static function changedAt(): CarbonImmutable
    {
        $timestamp = Cache::rememberForever(self::CHANGED_AT_KEY, fn (): int => now()->getTimestamp());

        return CarbonImmutable::createFromTimestampUTC((int) $timestamp);
    }
}
