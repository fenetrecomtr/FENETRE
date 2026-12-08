<?php

namespace App\Site\Routing;

/**
 * Site içi yol güvenliği: `/yol` biçimi kabul edilir; protokol-göreli (`//alan`) ve tarayıcıların `//` gibi
 * yorumladığı ters eğik çizgili (`/\alan`) ya da kontrol karakterli (`/<TAB>/alan`) adresler reddedilir.
 * Açık yönlendirme (open redirect) savunmasının tek noktasıdır; doğrulama kuralları ve yönlendirici ortak kullanır.
 */
final class SafeInternalPath
{
    public static function isSafe(string $target): bool
    {
        // `D`: `$` yalnız dizgenin sonunu eşler; aksi halde sondaki satır sonu (`/yol\n`) güvenli sayılırdı.
        return preg_match('#^/(?![/\\\\])[^\x00-\x1F\x7F\\\\]*$#D', $target) === 1;
    }
}
