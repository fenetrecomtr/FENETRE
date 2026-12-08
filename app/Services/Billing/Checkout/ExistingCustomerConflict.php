<?php

namespace App\Services\Billing\Checkout;

use App\Models\Customer;
use RuntimeException;

/**
 * Formdaki e-posta kayıtlı bir müşteriye ait ama vergi bilgisi eşleşmiyor. Yeni müşteri açılmaz ve mevcut kayıt
 * değiştirilmez; adrese yalnız parola belirleme bağlantısı gönderilir (hesap ele geçirme ve yinelenen kayıt önlemi).
 */
final class ExistingCustomerConflict extends RuntimeException
{
    public function __construct(public readonly Customer $customer)
    {
        parent::__construct('E-posta kayıtlı bir müşteriye ait; vergi bilgisi eşleşmiyor.');
    }
}
