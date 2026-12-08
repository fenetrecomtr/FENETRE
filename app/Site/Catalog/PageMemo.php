<?php

namespace App\Site\Catalog;

use App\Site\Rendering\SiteContext;
use Closure;
use WeakMap;

/**
 * Tek sayfa isteği boyunca (aynı `SiteContext` nesnesi) hesapları ve "bir kez" kararlarını saklar.
 *
 * Aynı sayfada birden çok katalog bloğu (plan kartları, fiyat tablosu, karşılaştırma matrisi) aynı planları ve fiyatları
 * ister; bu sınıf onları sayfa başına bir kez hesaplatır ve sorgu sayısını blok sayısından bağımsız tutar. Depo, bağlam
 * nesnesine zayıf bağlıdır: istek bitip bağlam çöpe gidince kayıtlar da kendiliğinden silinir, istekler birbirine sızmaz.
 */
final class PageMemo
{
    /** @var WeakMap<SiteContext, array<string, mixed>>|null */
    private static ?WeakMap $store = null;

    /** Anahtarın değerini bağlam için bir kez hesaplar; sonraki çağrılar saklanan değeri döndürür. */
    public function remember(SiteContext $context, string $key, Closure $resolve): mixed
    {
        $entries = self::store()[$context] ?? [];

        if (array_key_exists($key, $entries)) {
            return $entries[$key];
        }

        // Hesap başka anahtarları da saklayabilir (iç içe çağrı); bu yüzden değer üretildikten sonra kayıt yeniden okunur.
        $value = $resolve();

        $entries = self::store()[$context] ?? [];
        $entries[$key] = $value;
        self::store()[$context] = $entries;

        return $value;
    }

    /** Anahtar bağlam için ilk kez isteniyorsa true döner (sayfada bir kez basılacak parçalar için). */
    public function claim(SiteContext $context, string $key): bool
    {
        $entries = self::store()[$context] ?? [];

        if (array_key_exists('claim:'.$key, $entries)) {
            return false;
        }

        $entries['claim:'.$key] = true;
        self::store()[$context] = $entries;

        return true;
    }

    /** @return WeakMap<SiteContext, array<string, mixed>> */
    private static function store(): WeakMap
    {
        return self::$store ??= new WeakMap;
    }
}
