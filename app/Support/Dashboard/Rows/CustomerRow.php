<?php

namespace App\Support\Dashboard\Rows;

use Carbon\CarbonImmutable;

/**
 * Son eklenen müşteri satırı.
 * Kimlik olarak yalnızca `public_id` (ULID) taşınır; iç `id` ve ham lisans anahtarı dışarı çıkmaz.
 */
final readonly class CustomerRow
{
    public function __construct(
        public string $publicId,
        public string $name,
        public string $type,
        public CarbonImmutable $createdAt,
    ) {}
}
