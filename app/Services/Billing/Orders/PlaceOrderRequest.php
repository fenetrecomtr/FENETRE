<?php

namespace App\Services\Billing\Orders;

use App\Enums\Billing\OrderSource;
use App\Enums\Billing\OrderType;
use App\Enums\BillingPeriod;
use App\Models\Billing\Order;
use App\Models\Billing\Subscription;
use App\Models\Customer;
use App\Services\Billing\Pricing\ProrationWindow;
use App\Services\Billing\Pricing\QuoteItem;

/**
 * Sipariş yerleştirme isteği. Fiyat içermez: tutarlar sunucuda `PriceQuoter` ile hesaplanır (istemciden gelen
 * fiyat/tutar bu yapıya hiçbir yoldan giremez).
 */
final readonly class PlaceOrderRequest
{
    /** @param  list<QuoteItem>  $items */
    public function __construct(
        public Customer $customer,
        public string $currency,
        public BillingPeriod $billingPeriod,
        public array $items,
        public OrderType $type = OrderType::NewSubscription,
        public OrderSource $source = OrderSource::Checkout,
        public ?string $couponCode = null,
        public ?Subscription $subscription = null,
        public ?ProrationWindow $proration = null,
        public ?string $locale = null,
        public ?string $ip = null,
        public ?string $userAgent = null,
        public ?string $notes = null,
        public ?Order $cart = null,
    ) {}
}
