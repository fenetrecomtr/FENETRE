<?php

namespace App\Support\Lang;

/** Çeviri metinlerindeki Laravel yer tutucularının (:name, :Name, :NAME) kaynakla uyumunu denetler. */
final class PlaceholderValidator
{
    private const PATTERN = '/:[A-Za-z_][A-Za-z0-9_]*/';

    /**
     * @return list<string> Metindeki benzersiz yer tutucular (sıralı).
     */
    public static function tokens(string $text): array
    {
        preg_match_all(self::PATTERN, $text, $matches);

        // `:Attribute`/`:ATTRIBUTE` Laravel'in cümle başı büyük harf biçimleridir; `:attribute` ile aynı yer tutucudur.
        $tokens = array_values(array_unique(array_map(
            fn (string $token): string => strcasecmp($token, ':attribute') === 0 ? ':attribute' : $token,
            $matches[0],
        )));
        sort($tokens);

        return $tokens;
    }

    /**
     * Kaynak metne göre eksik ve fazla yer tutucuları döndürür (büyük/küçük harf duyarlı).
     *
     * @return array{missing: list<string>, unexpected: list<string>}
     */
    public static function compare(string $source, string $translation): array
    {
        $expected = self::tokens($source);
        $actual = self::tokens($translation);

        return [
            'missing' => array_values(array_diff($expected, $actual)),
            'unexpected' => array_values(array_diff($actual, $expected)),
        ];
    }

    /** Çeviri, kaynakla aynı yer tutucu kümesine sahipse true. */
    public static function matches(string $source, string $translation): bool
    {
        $result = self::compare($source, $translation);

        return $result['missing'] === [] && $result['unexpected'] === [];
    }
}
