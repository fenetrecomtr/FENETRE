<?php

namespace App\Services\Billing\Coupons;

use App\Enums\Billing\CouponRejection;
use RuntimeException;

/** Kupon uygulanamadığında fırlatılır; `reason` müşteriye gösterilecek nedeni taşır. */
final class CouponRejected extends RuntimeException
{
    public function __construct(public readonly CouponRejection $reason)
    {
        parent::__construct('Kupon uygulanamadı: '.$reason->value);
    }
}
