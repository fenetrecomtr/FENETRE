<?php

namespace App\Services\Licensing\Exceptions;

use RuntimeException;

/** İmza anahtarı yönetiminde (üretim, etkinleştirme, emekli etme) reddedilen işlem. Mesaj çevrilmiş ve sırsızdır. */
final class SigningKeyException extends RuntimeException
{
    /** @param  array<string, scalar>  $replace */
    public static function because(string $reason, array $replace = []): self
    {
        return new self(__('license.keys.errors.'.$reason, $replace));
    }
}
