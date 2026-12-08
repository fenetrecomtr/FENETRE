<?php

namespace App\Services\Licensing\KeyRotation;

use RuntimeException;

/** Rotasyon adımında reddedilen işlem (yanlış sıra, eksik anahtar). Mesaj çevrilmiş ve sırsızdır. */
final class KeyRotationException extends RuntimeException
{
    /** @param  array<string, scalar>  $replace */
    public static function because(string $reason, array $replace = []): self
    {
        return new self(__('license_releases.keys.errors.'.$reason, $replace));
    }
}
