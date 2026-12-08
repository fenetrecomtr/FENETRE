<?php

namespace App\Services\Billing\Tax;

use App\Enums\Billing\TaxIdStatus;

/** Vergi numarası doğrulama sonucu: normalize edilmiş numara ve durum. */
final readonly class TaxIdVerification
{
    public function __construct(
        public TaxIdStatus $status,
        public string $normalizedTaxId,
    ) {}

    public function isValid(): bool
    {
        return $this->status === TaxIdStatus::Valid;
    }
}
