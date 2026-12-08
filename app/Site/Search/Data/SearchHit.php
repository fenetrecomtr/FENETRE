<?php

namespace App\Site\Search\Data;

/** Bir arama sonucu: sonuç sayfasında ve öneri uç noktasında gösterilen düz veri. */
final readonly class SearchHit
{
    public function __construct(
        public string $docType,
        public string $title,
        public string $urlPath,
        public string $excerpt,
        /** Vurgulu parça üretimi için düz gövde metni. */
        public string $body,
        public float $score = 0.0,
    ) {}
}
