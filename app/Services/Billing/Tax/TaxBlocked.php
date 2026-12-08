<?php

namespace App\Services\Billing\Tax;

use App\Enums\Billing\TaxBlockReason;
use RuntimeException;

/** Vergi kararı satışı engellediğinde fırlatılır; `reason` müşteriye gösterilecek nedeni taşır. */
final class TaxBlocked extends RuntimeException
{
    public function __construct(public readonly TaxBlockReason $reason)
    {
        parent::__construct('Satış vergi kararı nedeniyle engellendi: '.$reason->value);
    }
}
