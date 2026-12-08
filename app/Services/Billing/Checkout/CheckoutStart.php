<?php

namespace App\Services\Billing\Checkout;

use App\Models\Billing\Order;

/** Yerleştirilen sipariş ve müşterinin yönlendirileceği barındırılan ödeme sayfası adresi. */
final readonly class CheckoutStart
{
    public function __construct(
        public Order $order,
        public string $redirectUrl,
    ) {}
}
