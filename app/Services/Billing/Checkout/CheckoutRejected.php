<?php

namespace App\Services\Billing\Checkout;

use RuntimeException;

/**
 * Ödeme akışında müşteriye gösterilecek, kurtarılabilir bir ret. `field` hatanın bağlanacağı form alanıdır
 * (`form` = genel uyarı); `messageKey` çeviri anahtarıdır, ham istisna iletisi müşteriye gösterilmez.
 */
final class CheckoutRejected extends RuntimeException
{
    /** @param  array<string, string|int>  $replace Çeviri yer tutucuları */
    public function __construct(
        public readonly string $field,
        public readonly string $messageKey,
        public readonly array $replace = [],
    ) {
        parent::__construct($messageKey);
    }

    /** Müşteriye gösterilecek yerelleştirilmiş ileti. */
    public function translated(): string
    {
        return __($this->messageKey, $this->replace);
    }
}
