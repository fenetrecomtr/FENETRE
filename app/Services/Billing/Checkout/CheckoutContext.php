<?php

namespace App\Services\Billing\Checkout;

/** İsteğin sipariş kaydına ve kötüye kullanım sınırlarına geçen istemci bilgisi. */
final readonly class CheckoutContext
{
    public function __construct(
        public ?string $ip,
        public ?string $userAgent,
    ) {}
}
