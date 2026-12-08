<?php

namespace App\Services\Support\Exceptions;

use DomainException;

/** Gönderici engel listesinde; talep açılmaz. */
class SenderBlocked extends DomainException
{
    public static function make(): self
    {
        return new self(__('support.errors.sender_blocked'));
    }
}
