<?php

namespace Tests\Architecture;

/**
 * Dil dosyalarını doğrudan dosya sisteminden okuyan mimari test yardımcısı (uygulama çeviri yükleyicisinden bağımsız).
 * Anahtarlar `grup.yol.anahtar` biçiminde düzleştirilir; yalnız metin yaprakları döner.
 */
final class LangCatalog
{
    /** Ürünün zorunlu beş dili (kanonik sıra); yeni diller eklenebilir ama bunlar eksiksiz olmak zorundadır. */
    public const REQUIRED = ['tr', 'en', 'de', 'fr', 'nl'];

    /**
     * Desteklenen tüm dil kodları (zorunlu beşli dahil, `config/locales.php`'den).
     *
     * @return list<string>
     */
    public static function locales(): array
    {
        return array_values(array_unique([...self::REQUIRED, ...array_keys((array) config('locales.supported'))]));
    }

    /**
     * Bir dilin PHP grup dosyaları: grup adı => düzleştirilmiş `anahtar => değer`.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function groups(string $locale): array
    {
        static $cache = [];

        if (isset($cache[$locale])) {
            return $cache[$locale];
        }

        $groups = [];

        foreach (glob(base_path("lang/{$locale}/*.php")) ?: [] as $file) {
            $groups[basename($file, '.php')] = self::flatten((array) require $file);
        }

        ksort($groups);

        return $cache[$locale] = $groups;
    }

    /**
     * Tüm PHP grup anahtarları: `grup.yol` => değer.
     *
     * @return array<string, mixed>
     */
    public static function entries(string $locale): array
    {
        static $cache = [];

        if (isset($cache[$locale])) {
            return $cache[$locale];
        }

        $entries = [];

        foreach (self::groups($locale) as $group => $keys) {
            foreach ($keys as $key => $value) {
                $entries[$group.'.'.$key] = $value;
            }
        }

        return $cache[$locale] = $entries;
    }

    /**
     * JSON çeviri dosyası (`lang/{dil}.json`): özgün metin => çeviri.
     *
     * @return array<string, string>
     */
    public static function json(string $locale): array
    {
        $path = base_path("lang/{$locale}.json");

        return is_file($path) ? (array) json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : [];
    }

    /**
     * Yer tutucular: Laravel `:ad` ve şablon `{{ yol }}` biçimleri, sıralı ve benzersiz.
     * Laravel'in büyük/küçük harf varyantları (`:Attribute`, `:ATTRIBUTE`) aynı yer tutucu sayılır.
     *
     * @return list<string>
     */
    public static function placeholders(string $text): array
    {
        preg_match_all('/(?<![\w:]):([A-Za-z_]\w*)|\{\{\s*([^}]+?)\s*\}\}/u', $text, $matches);

        $found = array_values(array_unique([
            ...array_map(fn (string $name): string => ':'.strtolower($name), array_filter($matches[1])),
            ...array_map(fn (string $name): string => '{{ '.$name.' }}', array_filter($matches[2])),
        ]));
        sort($found);

        return $found;
    }

    /**
     * @param  array<string, mixed>  $array
     * @return array<string, mixed>
     */
    private static function flatten(array $array, string $prefix = ''): array
    {
        $flat = [];

        foreach ($array as $key => $value) {
            is_array($value)
                ? $flat += self::flatten($value, $prefix.$key.'.')
                : $flat[$prefix.$key] = $value;
        }

        return $flat;
    }
}
