<?php

namespace App\Services\Billing\Gateways;

use Illuminate\Support\Str;

/**
 * Sağlayıcıdan gelen serbest metni saklamaya/günlüğe yazmaya uygun hâle getirir: 12-19 haneli sayı dizileri
 * (boşluk ya da tireyle gruplanmış olanlar dahil; olası kart numarası) maskelenir, metin kırpılır. Kart verisi hiçbir kayda girmez (PCI SAQ A).
 */
final class SafeText
{
    public static function clean(?string $text, int $limit = 255): ?string
    {
        if ($text === null || trim($text) === '') {
            return null;
        }

        $masked = preg_replace('/\b\d(?:[ -]?\d){11,18}\b/', '[masked]', $text) ?? '';

        return Str::limit(trim($masked), $limit, '');
    }
}
