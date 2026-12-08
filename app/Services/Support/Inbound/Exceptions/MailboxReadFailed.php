<?php

namespace App\Services\Support\Inbound\Exceptions;

use RuntimeException;
use Throwable;

/** Posta kutusuna bağlanılamadı veya iletiler okunamadı (ayrıntı kutunun `last_error` alanına kısaltılarak yazılır). */
class MailboxReadFailed extends RuntimeException
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, 0, $previous);
    }
}
