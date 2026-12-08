<?php

namespace App\Services\Licensing;

/** İstemciden gelen serbest metni günlüğe yazılabilir hâle getirir (kontrol karakteri atar, uzunluğa kırpar). */
final class LogText
{
    public static function clean(mixed $value, int $maxLength): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', mb_scrub($value));
        $clean = mb_substr((string) $clean, 0, $maxLength);

        return $clean === '' ? null : $clean;
    }
}
