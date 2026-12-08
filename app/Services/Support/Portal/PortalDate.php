<?php

namespace App\Services\Support\Portal;

use Carbon\CarbonInterface;

/** Portalda gösterilen tarih ve saatlerin tek biçimi: portal dilinde, destek saat diliminde (yoksa uygulama saat diliminde). */
final class PortalDate
{
    /** Okunur biçim (örn. "7 Aralık 2026 14:30"). */
    public static function label(CarbonInterface $at): string
    {
        return self::localize($at)->isoFormat('LLL');
    }

    /** Makine okunur biçim (`<time datetime>`). */
    public static function iso(CarbonInterface $at): string
    {
        return $at->toIso8601String();
    }

    private static function localize(CarbonInterface $at): CarbonInterface
    {
        $timezone = config('support.timezone');

        return $at->copy()->timezone(is_string($timezone) && $timezone !== '' ? $timezone : (string) config('app.timezone'))->locale(app()->getLocale());
    }
}
