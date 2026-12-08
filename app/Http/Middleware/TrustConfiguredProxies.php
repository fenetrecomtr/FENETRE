<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies;

/**
 * Güvenilir ters vekil listesini `config('security.trusted_proxies')` (ortam: `TRUSTED_PROXIES`) üzerinden okur.
 *
 * `bootstrap/app.php` yapılandırma yüklenmeden çalıştığı için liste orada okunamaz; bu sınıf çerçevenin
 * `TrustProxies` ara katmanının yerini alır ve listeyi istek anında yapılandırmadan alır. Liste boşsa
 * `X-Forwarded-*` başlıklarına güvenilmez; böylece sahte `X-Forwarded-For` ile hız sınırı atlatılamaz.
 */
class TrustConfiguredProxies extends TrustProxies
{
    /** @return array<int, string>|string|null */
    protected function proxies()
    {
        $configured = config('security.trusted_proxies');

        return is_string($configured) && trim($configured) !== '' ? trim($configured) : null;
    }
}
