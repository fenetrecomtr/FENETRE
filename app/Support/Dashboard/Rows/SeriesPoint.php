<?php

namespace App\Support\Dashboard\Rows;

/**
 * Zaman serisinde tek nokta; para birimi başına ayrı seri çizilir (para birimleri toplanmaz).
 */
final readonly class SeriesPoint
{
    public function __construct(
        public string $label,
        public string $amount,
        public string $currency,
    ) {}
}
