<?php

namespace App\Services\Billing\Checkout;

/**
 * Sipariş ya da teklif özetinin görünüme hazır, biçimlendirilmiş hâli: kalem satırları, ara toplam/indirim/vergi satırları ve
 * genel toplam. Tutarlar para değer nesnesiyle dile göre biçimlenmiştir (float yok); görünüm yalnız basar.
 */
final readonly class CheckoutSummary
{
    /**
     * @param  list<array{label: string, period: string, amount: string}>  $lines  Kalemler (indirim öncesi tutar)
     * @param  list<array{label: string, value: string, kind: string}>  $rows  Ara toplam, indirim ve vergi satırları (`kind`: subtotal|discount|tax)
     * @param  string  $total  Biçimlenmiş genel toplam
     * @param  string  $totalAmount  Ham genel toplam (formun `expected_total` alanı için)
     * @param  string|null  $taxNote  Vergi muamelesinin açıklaması (ters vergilendirme, OSS ...)
     */
    public function __construct(
        public array $lines,
        public array $rows,
        public string $total,
        public string $totalAmount,
        public ?string $taxNote,
    ) {}
}
