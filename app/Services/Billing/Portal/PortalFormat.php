<?php

namespace App\Services\Billing\Portal;

use App\Support\Money;
use Carbon\CarbonInterface;

/**
 * Portal görünümlerinin tarih ve tutar biçimlendirmesi: yalnız gösterim, hesap yapılmaz. Biçim, yanıtın o an ayarlı dilindedir
 * (`BillingController::useLocale`); tutarlar `Money` ile (float kullanmadan) biçimlenir.
 */
final class PortalFormat
{
    /** Yalnız tarih: "3 Aralık 2026". Boşsa null. */
    public static function date(?CarbonInterface $at): ?string
    {
        return $at?->copy()->locale(app()->getLocale())->isoFormat('LL');
    }

    /** Tarih ve saat: "3 Aralık 2026 14:05". Boşsa null. */
    public static function dateTime(?CarbonInterface $at): ?string
    {
        return $at?->copy()->locale(app()->getLocale())->isoFormat('LLL');
    }

    /** Makine okunur tarih (`<time datetime>` için). */
    public static function iso(?CarbonInterface $at): ?string
    {
        return $at?->toIso8601String();
    }

    /** Tutarı dilin para biçiminde döndürür. */
    public static function money(string $amount, string $currency): string
    {
        return (new Money($amount, $currency))->format(app()->getLocale());
    }

    /**
     * Enum renk adını (`getColor()`: success, warning, danger, info, gray) tasarım sistemi rozet türüne çevirir.
     */
    public static function badge(?string $color): string
    {
        return match ($color) {
            'success' => 'success',
            'warning' => 'warning',
            'danger' => 'destructive',
            'info' => 'info',
            default => 'secondary',
        };
    }
}
