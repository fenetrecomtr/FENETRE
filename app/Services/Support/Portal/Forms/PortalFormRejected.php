<?php

namespace App\Services\Support\Portal\Forms;

use RuntimeException;

/** Doğrulama kuralları dışındaki gönderim reddi (hız sınırı, bot doğrulaması, kapalı talep ...): alan anahtarı ve dile uygun ileti. */
final class PortalFormRejected extends RuntimeException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}
