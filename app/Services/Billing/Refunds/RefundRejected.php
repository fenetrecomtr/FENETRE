<?php

namespace App\Services\Billing\Refunds;

use RuntimeException;
use Throwable;

/**
 * Yönetici iadesi iş kurallarına aykırı ya da sağlayıcı tarafından reddedildi. Veritabanı gibi altyapı hataları bu
 * sınıfı taşımaz; bildirimde yalnız bu iletiler gösterilir.
 */
final class RefundRejected extends RuntimeException
{
    /** @param  string  $reason  `billing_panel.payments.errors` altındaki anahtar */
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self((string) __("billing_panel.payments.errors.{$reason}"), previous: $previous);
    }

    /** Sağlayıcının kendi (çevrilemeyen) ret iletisini taşır. */
    public static function byProvider(string $message, Throwable $previous): self
    {
        return new self($message, previous: $previous);
    }
}
