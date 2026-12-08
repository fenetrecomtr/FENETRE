<?php

namespace App\Services\Licensing\Events;

use App\Models\License;

/** Aynı lisans için kısa sürede çok sayıda farklı alan adı reddedildi (paylaşım şüphesi). Bildirim katmanı dinler. */
final readonly class LicenseSharingSuspected
{
    /** @param  list<string>  $domains  Son 24 saatte reddedilen farklı alan adları. */
    public function __construct(
        public License $license,
        public array $domains,
        public bool $suspended,
    ) {}
}
