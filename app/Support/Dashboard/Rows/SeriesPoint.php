<?php

namespace App\Support\Dashboard\Rows;

/**
 * Zaman serisinde tek nokta; para birimi başına ayrı seri çizilir (para birimleri toplanmaz).
 * Kimlik olarak yalnızca `public_id` (ULID) taşınır; iç `id` ve ham lisans anahtarı dışarı çıkmaz.
 */
final readonly class SeriesPoint
{
    public function __construct(
        public string $label,
        public string $amount,
        public string $currency,
    ) {}
}
