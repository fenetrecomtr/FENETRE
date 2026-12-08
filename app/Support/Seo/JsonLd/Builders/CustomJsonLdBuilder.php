<?php

namespace App\Support\Seo\JsonLd\Builders;

use App\Support\Seo\JsonLd\JsonLdValidator;

/**
 * Panelden elle girilen JSON-LD. Geçersiz JSON veya izin verilmeyen `@context` sessizce atlanır (kayıtta zaten doğrulanır).
 * Tek düğümlü belge `build()` ile, `@graph` içeren belge `nodes()` ile alınır; çıktıyı kodlama grafik katmanında
 * (`JsonLdGraph::toJson`) kaçışlı yapılır, ham dize hiçbir zaman basılmaz.
 */
final class CustomJsonLdBuilder implements JsonLdBuilder
{
    public function __construct(private readonly ?string $json) {}

    /** Tek düğümlü belgenin düğümü; `@graph` içeren belge için null (bkz. `nodes()`). */
    public function build(): ?array
    {
        $nodes = $this->nodes();

        return count($nodes) === 1 && ! isset($this->decode()['@graph']) ? $nodes[0] : null;
    }

    /**
     * Belgedeki tüm düğümler: `@graph` varsa her öğe ayrı düğüm olur, yoksa belgenin kendisi tek düğümdür.
     *
     * @return list<array<string, mixed>>
     */
    public function nodes(): array
    {
        $decoded = $this->decode();

        if ($decoded === null) {
            return [];
        }

        unset($decoded['@context']);

        if (isset($decoded['@graph'])) {
            return array_values(array_filter((array) $decoded['@graph'], 'is_array'));
        }

        return [$decoded];
    }

    /** @return array<string, mixed>|null */
    private function decode(): ?array
    {
        if (blank($this->json)) {
            return null;
        }

        $decoded = json_decode($this->json, true);

        if (! is_array($decoded) || ! JsonLdValidator::isAllowedContext($decoded['@context'] ?? null)) {
            return null;
        }

        return $decoded;
    }
}
