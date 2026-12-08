<?php

namespace App\Services\Billing\Invoicing;

use LogicException;

/** Fatura/kredi notu iş kuralı ihlali (geçersiz durum, aşan kredi tutarı vb.). */
final class InvoiceException extends LogicException
{
    public static function orderNotInvoiceable(string $status): self
    {
        return new self(sprintf('"%s" durumundaki sipariş için fatura kesilemez.', $status));
    }

    public static function notCreditable(string $reason): self
    {
        return new self('Kredi notu kesilemez: '.$reason);
    }

    public static function notVoidable(string $reason): self
    {
        return new self('Fatura geçersiz kılınamaz: '.$reason);
    }

    public static function invalidDocument(string $reason): self
    {
        return new self('Geçersiz belge işlemi: '.$reason);
    }
}
