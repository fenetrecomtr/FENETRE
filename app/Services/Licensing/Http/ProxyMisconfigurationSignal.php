<?php

namespace App\Services\Licensing\Http;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Vekil arkasında olup `TRUSTED_PROXIES` boş bırakılmasını (istek `X-Forwarded-*` başlığı taşıyor ama başlıklara
 * güvenilmiyor) fark eder. Bu durumda istemci IP'si vekil adresi olur ve tek bir kötü niyetli kullanıcı, paylaşılan
 * oran sınırlarını tüketip herkesin etkinleştirmesini engelleyebilir. Sinyal saatte en çok bir kez günlüğe yazılır ve
 * `licensing:health` tarafından okunur; istek akışına ve cevaba hiçbir etkisi yoktur.
 */
final class ProxyMisconfigurationSignal
{
    private const CACHE_KEY = 'license:proxy-untrusted';

    private const TTL_SECONDS = 3600;

    public static function observe(Request $request): void
    {
        $forwarded = $request->headers->has('X-Forwarded-For') || $request->headers->has('X-Forwarded-Proto');

        if (! $forwarded || self::trustsProxies()) {
            return;
        }

        if (Cache::add(self::CACHE_KEY, now()->toIso8601String(), self::TTL_SECONDS)) {
            Log::warning('License API received proxy headers while TRUSTED_PROXIES is empty; rate limits treat all clients as one address.');
        }
    }

    /** Son bir saatte sinyal görüldü mü? */
    public static function raised(): bool
    {
        return Cache::has(self::CACHE_KEY);
    }

    private static function trustsProxies(): bool
    {
        $configured = config('security.trusted_proxies');

        return is_string($configured) && trim($configured) !== '';
    }
}
