<?php

namespace App\Services\Billing\Checkout;

use App\Enums\Billing\TaxIdStatus;
use App\Services\Billing\Pricing\Quote;

/**
 * Özet ekranının verisi: sunucuda hesaplanmış teklif (yoksa neden), kupon sorunu ve vergi numarası doğrulama durumu.
 * `blocker` varsa sipariş tamamlanamaz; `couponProblem` yalnız kuponu etkiler (teklif kuponsuz hesaplanır).
 */
final readonly class CheckoutPreview
{
    public function __construct(
        public ?Quote $quote,
        public ?CheckoutRejected $blocker = null,
        public ?CheckoutRejected $couponProblem = null,
        public TaxIdStatus $taxIdStatus = TaxIdStatus::Unchecked,
    ) {}

    public function canPlace(): bool
    {
        return $this->quote !== null && $this->blocker === null;
    }
}
