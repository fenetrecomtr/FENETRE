<?php

namespace App\Services\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Otomatik yanıt (talep alındı onayı) döngü ve posta bombası koruması: aynı adrese saatte en çok
 * `support.autoresponder.per_address_per_hour` (varsayılan 1) otomatik yanıt gider. Adres özetle anahtarlanır.
 */
class AutoResponderGuard
{
    private const WINDOW_SECONDS = 3600;

    /** Bu adrese şimdi otomatik yanıt gönderilebilir mi? Evetse hak tüketilir. */
    public function allow(string $email): bool
    {
        $key = 'support:autoresponder:'.hash('sha256', mb_strtolower(trim($email)));
        $limit = max(1, (int) config('support.autoresponder.per_address_per_hour', 1));

        Cache::add($key, 0, self::WINDOW_SECONDS);

        return Cache::increment($key) <= $limit;
    }
}
