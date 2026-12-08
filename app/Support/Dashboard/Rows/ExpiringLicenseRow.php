<?php

namespace App\Support\Dashboard\Rows;

use Carbon\CarbonImmutable;

/**
 * Süresi dolmak üzere olan lisans satırı; ham anahtar yok, yalnız ipucu.
 * Kimlik olarak yalnızca `public_id` (ULID) taşınır; iç `id` ve ham lisans anahtarı dışarı çıkmaz.
 */
final readonly class ExpiringLicenseRow
{
    public function __construct(
        public string $publicId,
        public string $keyHint,
        public string $customerName,
        public CarbonImmutable $expiresAt,
        public int $daysLeft,
    ) {}
}
