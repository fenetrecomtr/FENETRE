<?php

namespace App\Support\Ops;

use Closure;
use Illuminate\Support\Facades\URL;

/**
 * E-postayla giden (ve kurulum dışına verilen) imzalı bağlantıların kökü isteğin `Host` başlığından ya da şemasından DEĞİL
 * yapılandırılmış temel adresten (`app.url`) alınır: takma bir alan adından ya da TLS'i sonlandıran bir vekilin arkasından
 * gelen istek bağlantıyı başka bir köke yazdıramaz ve kuyrukta üretilen bağlantıyla aynı adres çıkar.
 */
final class ConfiguredUrl
{
    /**
     * Kök yalnız bu çağrı boyunca zorlanır.
     *
     * @param  Closure(): string  $generate
     */
    public static function make(Closure $generate): string
    {
        $root = rtrim((string) config('app.url'), '/');
        $scheme = parse_url($root, PHP_URL_SCHEME);

        URL::forceRootUrl($root);
        URL::forceScheme(is_string($scheme) ? $scheme : null);

        try {
            return $generate();
        } finally {
            URL::forceRootUrl(null);
            URL::forceScheme(null);
        }
    }
}
