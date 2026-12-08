<?php

namespace App\Services\Billing\Gateways\Data;

/** Barındırılan ödeme sayfası isteği. `paymentPublicId` sağlayıcıya idempotency/istemci referansı olarak gider. */
final readonly class CheckoutRequest
{
    /**
     * @param  list<CheckoutItem>  $items
     * @param  array<string, string>  $metadata  Kart verisi içermeyen izleme alanları (örn. `order_public_id`)
     */
    public function __construct(
        public string $paymentPublicId,
        public string $amount,
        public string $currency,
        public string $customerEmail,
        public string $locale,
        public string $returnUrl,
        public string $cancelUrl,
        public array $items,
        public array $metadata = [],
        public bool $saveMethod = false,
        /** Aynı müşterinin sağlayıcıdaki mevcut kaydı (kart ekleme sırasında yeni müşteri açılmasın diye). */
        public ?string $customerReference = null,
        public ?BuyerDetails $buyer = null,
    ) {}
}
