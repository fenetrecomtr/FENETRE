<?php

namespace App\Services\Support\Inbound\Exceptions;

use RuntimeException;
use Throwable;

/** Ham ileti ayrıştırılamadı (başlık/gövde ayrımı yok, gönderen yok veya MIME bozuk). */
class UnparsableMessage extends RuntimeException
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, 0, $previous);
    }
}
