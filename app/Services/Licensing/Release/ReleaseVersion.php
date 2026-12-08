<?php

namespace App\Services\Licensing\Release;

/** Sürüm numarası biçimi (`MAJOR.MINOR.PATCH`): ERP istemcisiyle aynı kural. */
final class ReleaseVersion
{
    public const PATTERN = '/^\d+\.\d+\.\d+$/D';

    public static function isValid(?string $version): bool
    {
        return $version !== null && preg_match(self::PATTERN, $version) === 1;
    }
}
