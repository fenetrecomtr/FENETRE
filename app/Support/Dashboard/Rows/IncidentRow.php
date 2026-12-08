<?php

namespace App\Support\Dashboard\Rows;

use Carbon\CarbonImmutable;

/**
 * Açık izleme olayı satırı.
 * Kimlik olarak yalnızca `public_id` (ULID) taşınır; iç `id` ve ham lisans anahtarı dışarı çıkmaz.
 */
final readonly class IncidentRow
{
    public function __construct(
        public string $publicId,
        public string $title,
        public string $severity,
        public string $status,
        public CarbonImmutable $startedAt,
    ) {}
}
