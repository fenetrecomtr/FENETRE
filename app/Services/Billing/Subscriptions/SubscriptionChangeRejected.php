<?php

namespace App\Services\Billing\Subscriptions;

use RuntimeException;

/**
 * Abonelik değişikliği iş kurallarına aykırı (örn. canlı olmayan abonelik, tanımsız fiyat, aynı plan). Müşteriye ya da
 * yöneticiye özel bir açıklaması olan retler çeviri anahtarını da taşır.
 */
final class SubscriptionChangeRejected extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $translationKey = null)
    {
        parent::__construct($message);
    }

    public static function translated(string $translationKey): self
    {
        return new self((string) __($translationKey), $translationKey);
    }
}
