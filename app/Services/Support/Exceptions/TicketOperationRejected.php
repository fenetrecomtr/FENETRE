<?php

namespace App\Services\Support\Exceptions;

use DomainException;

/** İş kuralı bir talep işlemini reddetti (ör. kapalı bilete birleştirme, uygun olmayan atanan). */
class TicketOperationRejected extends DomainException
{
    /** @param array<string, mixed> $replace */
    public static function because(string $translationKey, array $replace = []): self
    {
        return new self(__($translationKey, $replace));
    }
}
