<?php

namespace App\Site\Catalog;

/**
 * Blok verisini güvenle okur: panelden gelen değer beklenen türde değilse (dizi yerine metin vb.) boş sayılır; bozuk veri
 * sayfayı düşürmez.
 */
trait ReadsBlockData
{
    /**
     * Boş olmayan metin; yoksa null.
     *
     * @param  array<string, mixed>  $data
     */
    protected function text(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * Boş olmayan metinlerden oluşan liste.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    protected function texts(array $data, string $key): array
    {
        $value = $data[$key] ?? null;

        return is_array($value) ? array_values(array_filter(array_map(fn (mixed $item): string => is_string($item) ? trim($item) : '', $value), fn (string $item): bool => $item !== '')) : [];
    }
}
