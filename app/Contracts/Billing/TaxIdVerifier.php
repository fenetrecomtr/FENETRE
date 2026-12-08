<?php

namespace App\Contracts\Billing;

use App\Enums\Billing\TaxIdType;
use App\Services\Billing\Tax\TaxIdVerification;

/** Vergi numarası doğrulama sözleşmesi (yerel algoritma veya AB KDV no sorgusu). */
interface TaxIdVerifier
{
    /**
     * @param  string  $countryCode  ISO 3166-1 alpha-2 ülke kodu
     */
    public function verify(TaxIdType $type, string $taxId, string $countryCode): TaxIdVerification;
}
