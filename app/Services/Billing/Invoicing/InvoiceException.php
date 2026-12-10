<?php

namespace App\Services\Billing\Invoicing;

use LogicException;

/**
 * Fatura/kredi notu iş kuralı ihlali (geçersiz durum, aşan kredi tutarı vb.). İletiler `billing_panel.invoices.errors`
 * çevirilerinden gelir; neden, o dosyadaki `reasons` anahtarıdır.
 */
final class InvoiceException extends LogicException
{
    public static function orderNotInvoiceable(string $status): self
    {
        return new self((string) __('billing_panel.invoices.errors.order_not_invoiceable', ['status' => $status]));
    }

    public static function notCreditable(string $reason): self
    {
        return self::withReason('not_creditable', $reason);
    }

    public static function notVoidable(string $reason): self
    {
        return self::withReason('not_voidable', $reason);
    }

    public static function invalidDocument(string $reason): self
    {
        return self::withReason('invalid_document', $reason);
    }

    /** @param  string  $reason  `billing_panel.invoices.errors.reasons` altındaki anahtar */
    private static function withReason(string $key, string $reason): self
    {
        return new self((string) __("billing_panel.invoices.errors.{$key}", ['reason' => __("billing_panel.invoices.errors.reasons.{$reason}")]));
    }
}
