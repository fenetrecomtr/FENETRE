<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API kaynaklarının ortak tabanı. Veritabanı `id` değeri ASLA dışarı çıkmaz: kayıt `id` adıyla ULID `public_id` ile tanınır.
 * `?fields=a,b` ile alan kümesi daraltılabilir; yalnız kaynağın `schema()` içinde bildirdiği alanlar geçerlidir ve `id` her zaman döner.
 */
abstract class ApiResource extends JsonResource
{
    /**
     * Tüm alanlar ve OpenAPI türleri. Anahtar = alan adı, değer = OpenAPI şeması.
     *
     * @return array<string, array<string, mixed>>
     */
    abstract public static function schema(): array;

    /**
     * Kaydın tüm alan değerleri (`schema()` anahtarlarıyla aynı kümeyi döndürür).
     *
     * @return array<string, mixed>
     */
    abstract protected function fields(Request $request): array;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $attributes = $this->fields($request);
        $requested = $this->requestedFields($request);

        if ($requested === null) {
            return $attributes;
        }

        return array_intersect_key($attributes, ['id' => true, ...array_flip($requested)]);
    }

    /**
     * İstenen alanlar; istek yoksa null (tüm alanlar).
     *
     * @return list<string>|null
     */
    private function requestedFields(Request $request): ?array
    {
        $fields = $request->query('fields');

        if (! is_string($fields) || $fields === '') {
            return null;
        }

        return array_values(array_intersect(array_map('trim', explode(',', $fields)), array_keys(static::schema())));
    }
}
