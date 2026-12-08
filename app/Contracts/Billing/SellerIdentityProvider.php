<?php

namespace App\Contracts\Billing;

use App\Services\Billing\Invoicing\SellerIdentity;

/** Satıcı kimliği kaynağı: faturalara kopyalanan satıcı anlık görüntüsünü sağlar (kodda sabit kimlik yoktur). */
interface SellerIdentityProvider
{
    public function identity(): SellerIdentity;

    /** Satıcının bulunduğu ülke (ISO 3166-1 alpha-2); vergi kararının dayanağıdır. */
    public function countryCode(): string;
}
