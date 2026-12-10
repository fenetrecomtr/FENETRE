<?php

namespace App\Support;

use Illuminate\Support\MessageBag;

/** Doğrulama hata torbasını form yanıtlarının beklediği "alan => ileti listesi" biçimine çevirir. */
final class ValidationErrors
{
    /** @return array<string, list<string>> */
    public static function fields(MessageBag $errors): array
    {
        return array_map(array_values(...), $errors->messages());
    }
}
