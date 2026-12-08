<?php

namespace App\Support\Dashboard\Rows;

/**
 * Lisans aktivasyon özeti.
 * Kimlik olarak yalnızca `public_id` (ULID) taşınır; iç `id` ve ham lisans anahtarı dışarı çıkmaz.
 */
final readonly class ActivationSummary
{
    public function __construct(
        public int $active,
        public int $released,
        public int $total,
    ) {}
}
