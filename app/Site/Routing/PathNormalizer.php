<?php

namespace App\Site\Routing;

/**
 * Site yollarını tek biçime indirger: sorgu/parça atılır, eğik çizgiler sadeleşir, küçük harf.
 * Dil önekli site adresi üretimi `SiteUrlPolicy` içindedir.
 */
final class PathNormalizer
{
    /** Dil köküne göre yol; dil kökü boş dizgedir. Başta/sonda eğik çizgi yoktur. */
    public static function normalize(string $path): string
    {
        // `strtok` baştaki ayraçları atlardı (`?a=1` -> `a=1`); yalnız sorgudan oluşan yol boş yol olmalı.
        $path = substr($path, 0, strcspn($path, '?#'));
        $path = (string) preg_replace('#/{2,}#', '/', trim($path));

        return mb_strtolower(trim($path, '/'));
    }
}
