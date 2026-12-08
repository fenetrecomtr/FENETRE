<?php

namespace App\Services\Billing\Checkout;

/**
 * Fatura tipi: bireysel alıcıdan vergi numarası istenmez ve gönderilse de yok sayılır; kurumsal alıcının vergi numarası
 * ve vergi dairesi fatura ile vergi kararına (ters vergilendirme gibi) girer. Tür yalnız form tarafında bir seçimdir;
 * sipariş kaydına vergi numarasının varlığı yansır.
 */
enum InvoiceKind: string
{
    case Individual = 'individual';
    case Corporate = 'corporate';

    /**
     * Gönderilen değerden tür çıkarır. Değer geçersizse ya da hiç gönderilmemişse (eski istemciler, bağlantıyla gelen
     * ön seçim) vergi numarası dolu olan alıcı kurumsal sayılır.
     */
    public static function resolve(mixed $value, mixed $taxId = null): self
    {
        if (is_string($value) && ($kind = self::tryFrom($value)) !== null) {
            return $kind;
        }

        return is_string($taxId) && trim($taxId) !== '' ? self::Corporate : self::Individual;
    }

    /** Bu türde vergi numarası ve vergi dairesi kullanılır mı? */
    public function usesTaxId(): bool
    {
        return $this === self::Corporate;
    }
}
