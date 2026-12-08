<?php

namespace App\Services\Licensing\Release;

use RuntimeException;

/**
 * Sürüm yayın hattında reddedilen işlem (geçersiz sürüm, güvensiz paket, yanlış durum geçişi).
 * Mesaj çevrilmiştir ve dosya yolu, anahtar gibi ayrıntı içermez; `reason` kodu makine tarafından okunur.
 */
final class ReleaseException extends RuntimeException
{
    /** @param  array<string, scalar>  $replace */
    private function __construct(public readonly string $reason, array $replace = [])
    {
        parent::__construct(__('license_releases.errors.'.$reason, $replace));
    }

    /** @param  array<string, scalar>  $replace */
    public static function because(string $reason, array $replace = []): self
    {
        return new self($reason, $replace);
    }
}
