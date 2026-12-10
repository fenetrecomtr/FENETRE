<?php

namespace App\Site\Search\Data;

use Carbon\CarbonInterface;

/** Dizine yazılacak tek içerik satırı: bir içeriğin tek dildeki düz metin görünümü. */
final readonly class SearchDocumentData
{
    public function __construct(
        public string $locale,
        /** page | post | catalog | faq */
        public string $docType,
        public string $sourceType,
        public int $sourceId,
        public string $title,
        public string $urlPath,
        public string $excerpt,
        public string $body,
        public string $headings = '',
        public string $tags = '',
        public ?CarbonInterface $publishedAt = null,
        public int $boost = 0,
    ) {}

    /** Motorlar arasında kararlı belge kimliği (Meilisearch yalnız harf, rakam, `-` ve `_` kabul eder). */
    public function key(): string
    {
        return self::keyFor($this->locale, $this->docType, $this->sourceType, $this->sourceId);
    }

    /** Anahtarın tek üretim yeri; belge nesnesi olmadan (kayıtlı satırdan) silerken de aynı biçim kullanılır. */
    public static function keyFor(string $locale, string $docType, string $sourceType, int|string $sourceId): string
    {
        return implode('-', [$locale, $docType, $sourceType, $sourceId]);
    }
}
