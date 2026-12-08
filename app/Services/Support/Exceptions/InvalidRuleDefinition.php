<?php

namespace App\Services\Support\Exceptions;

use DomainException;

/** Atama kuralı tanımı beyaz listeye uymuyor. */
class InvalidRuleDefinition extends DomainException
{
    /** @param list<string> $problems */
    public function __construct(public readonly array $problems)
    {
        parent::__construct(implode(' ', $problems));
    }
}
