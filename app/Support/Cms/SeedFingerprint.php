<?php

namespace App\Support\Cms;

/**
 * Blok listesinin kurulumdan bağımsız parmak izi: "bu sayfa hâlâ tohumun yazdığı hâlde mi?" sorusunun tek cevabı.
 * Kuruluma göre değişen değerler (medya ve grup kimlikleri, marka adı, adres sonundaki eğik çizgi) ve boş alanlar
 * yok sayılır; metin, sıra, tür ya da seçenekteki en küçük değişiklik parmak izini değiştirir.
 */
final class SeedFingerprint
{
    /** Kurulumda üretilen kimlik taşıyan alanlar. */
    private const ID_KEYS = ['image', 'media', 'group_id'];

    /** Adres taşıyan alanlar; sondaki eğik çizgi adres politikasına göre değişir. */
    private const URL_KEYS = ['url', 'cta_url'];

    /** @param  array<int|string, mixed>  $blocks */
    public static function of(array $blocks, string $brandName = ''): string
    {
        return sha1((string) json_encode(self::normalize($blocks, trim($brandName)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return array<int|string, mixed>
     */
    private static function normalize(array $values, string $brandName): array
    {
        $result = [];

        foreach ($values as $key => $value) {
            $value = match (true) {
                is_array($value) => self::normalize($value, $brandName),
                $value !== null && in_array($key, self::ID_KEYS, true) => '#',
                is_string($value) && in_array($key, self::URL_KEYS, true) => rtrim($value, '/'),
                is_string($value) && $brandName !== '' => str_replace($brandName, ':brand', $value),
                default => $value,
            };

            if ($value !== null && $value !== '' && $value !== []) {
                $result[$key] = $value;
            }
        }

        if (array_is_list($values)) {
            return array_values($result);
        }

        ksort($result);

        return $result;
    }
}
