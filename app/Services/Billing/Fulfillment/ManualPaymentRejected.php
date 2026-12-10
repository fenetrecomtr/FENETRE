<?php

namespace App\Services\Billing\Fulfillment;

use RuntimeException;

/** Havale/EFT onayı iş kurallarına aykırı (eksik referans, uygun olmayan sipariş, yinelenen dekont); ileti çevrilmiştir. */
final class ManualPaymentRejected extends RuntimeException
{
    /** @param  string  $reason  `billing_panel.orders.errors` altındaki anahtar */
    public static function because(string $reason): self
    {
        return new self((string) __("billing_panel.orders.errors.{$reason}"));
    }
}
