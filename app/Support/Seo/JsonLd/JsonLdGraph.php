<?php

namespace App\Support\Seo\JsonLd;

/**
 * Tek `@graph` çıktısı: düğümler `@id` ile bağlanır; aynı `@id` ikinci kez eklenirse birleştirilir (tekilleştirme).
 * Boş alanlar (null, '', []) çıktıdan temizlenir.
 */
final class JsonLdGraph
{
    /** @var array<string, array<string, mixed>> */
    private array $nodes = [];

    /** @var list<array<string, mixed>> */
    private array $anonymous = [];

    /** @param  array<string, mixed>|null  $node  null verilirse yok sayılır (builder'ın "atla" cevabı). */
    public function add(?array $node): self
    {
        if ($node === null || $node === []) {
            return $this;
        }

        // Panelden girilen özel JSON-LD'de @id dizi/nesne olabilir; yalnız metin kimlikler birleştirme anahtarıdır, diğerleri anonim düğüm sayılır.
        $id = is_string($node['@id'] ?? null) ? $node['@id'] : null;

        if ($id === null) {
            $this->anonymous[] = $node;
        } else {
            $this->nodes[$id] = isset($this->nodes[$id]) ? self::merge($this->nodes[$id], $node) : $node;
        }

        return $this;
    }

    /** @param  iterable<array<string, mixed>>  $nodes */
    public function addMany(iterable $nodes): self
    {
        foreach ($nodes as $node) {
            $this->add($node);
        }

        return $this;
    }

    /** @return array{'@context': string, '@graph': list<array<string, mixed>>} */
    public function toArray(): array
    {
        $graph = array_map(
            fn (array $node): array => self::prune($node),
            [...array_values($this->nodes), ...$this->anonymous],
        );

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /** `</script>` enjeksiyonuna karşı `<`, `>` ve `&` kaçışlıdır; çıktı okunur (girintili) tutulur. */
    public function toJson(): string
    {
        return (string) json_encode(
            $this->toArray(),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR,
        );
    }

    public function isEmpty(): bool
    {
        return $this->nodes === [] && $this->anonymous === [];
    }

    /**
     * Aynı `@id`'li iki düğümü birleştirir:
     * - `@type` değerleri tek bir listede birleşir (örn. Organization + LocalBusiness);
     * - iç içe nesneler anahtar anahtar birleşir;
     * - listeler (sameAs, areaServed...) indeks bazında karışmaz, sonradan gelen liste öncekinin yerini alır;
     * - sonradan gelen boş değer, öncekinin dolu değerini silmez.
     *
     * @param  array<string, mixed>  $existing
     * @param  array<string, mixed>  $incoming
     * @return array<string, mixed>
     */
    private static function merge(array $existing, array $incoming): array
    {
        foreach ($incoming as $key => $value) {
            if (! array_key_exists($key, $existing)) {
                $existing[$key] = $value;

                continue;
            }

            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $current = $existing[$key];

            if ($key === '@type') {
                $existing[$key] = self::mergeTypes($current, $value);
            } elseif (is_array($current) && is_array($value) && ! array_is_list($current) && ! array_is_list($value)) {
                $existing[$key] = self::merge($current, $value);
            } else {
                $existing[$key] = $value;
            }
        }

        return $existing;
    }

    /**
     * Tür değerlerini tekilleştirip birleştirir; tek tür kalırsa dizgi olarak bırakır.
     *
     * @return string|list<string>
     */
    private static function mergeTypes(mixed $current, mixed $incoming): string|array
    {
        $types = array_values(array_unique([...(array) $current, ...(array) $incoming]));

        return count($types) === 1 ? $types[0] : $types;
    }

    /**
     * @param  array<mixed>  $value
     * @return array<mixed>
     */
    private static function prune(array $value): array
    {
        $wasList = array_is_list($value);

        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $item = self::prune($item);
            }

            if ($item === null || $item === '' || $item === []) {
                unset($value[$key]);
            } else {
                $value[$key] = $item;
            }
        }

        return $wasList ? array_values($value) : $value;
    }
}
