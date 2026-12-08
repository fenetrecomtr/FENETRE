<?php

namespace App\Support\Dashboard\Rows;

use Carbon\CarbonImmutable;

/**
 * Bekleyen modül talebi satırı.
 * Kimlik olarak yalnızca `public_id` (ULID) taşınır; iç `id` ve ham lisans anahtarı dışarı çıkmaz.
 */
final readonly class ModuleRequestRow
{
    public function __construct(
        public string $publicId,
        public string $keyHint,
        public string $customerName,
        public string $moduleKey,
        public int $requestCount,
        public CarbonImmutable $requestedAt,
    ) {}
}
