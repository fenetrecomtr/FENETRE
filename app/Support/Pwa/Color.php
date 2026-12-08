<?php

namespace App\Support\Pwa;

/**
 * Renk yardımcıları: "#RRGGBB" dönüşümü, sRGB karışımı, WCAG göreli parlaklık/kontrast ve algısal (OKLab) renk farkı.
 */
final class Color
{
    /**
     * "#RRGGBB" ya da "#RGB" => [r, g, b].
     *
     * @return list<int>
     */
    public static function rgb(string $hex): array
    {
        $hex = ltrim(self::normalize($hex) ?? $hex, '#');

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }

    /** Geçerli onaltılık rengi küçük harfli "#rrggbb" biçimine getirir; renk değilse null. */
    public static function normalize(?string $value): ?string
    {
        $value = strtolower(trim((string) $value));

        if (preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/D', $value) !== 1) {
            return null;
        }

        return strlen($value) === 4 ? (string) preg_replace('/([0-9a-f])/', '$1$1', $value) : $value;
    }

    /**
     * sRGB karışımı (CSS `color-mix(in srgb, $base, $other $share)` ile aynı sonuç).
     *
     * @param  float  $share  İkinci rengin payı (0 ... 1)
     */
    public static function mix(string $base, string $other, float $share): string
    {
        $mixed = array_map(
            fn (int $from, int $to): int => (int) round($from + ($to - $from) * $share),
            self::rgb($base),
            self::rgb($other),
        );

        return sprintf('#%02x%02x%02x', ...$mixed);
    }

    /**
     * WCAG göreli parlaklık (0 koyu ... 1 açık).
     *
     * @param  list<int>  $rgb
     */
    public static function luminance(array $rgb): float
    {
        [$r, $g, $b] = array_map(self::linear(...), $rgb);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /** İki rengin WCAG kontrast oranı (1 ... 21). */
    public static function contrast(string $first, string $second): float
    {
        $a = self::luminance(self::rgb($first));
        $b = self::luminance(self::rgb($second));

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    /** İki rengin OKLab uzaklığı (algısal fark; 0 aynı renk). */
    public static function distance(string $first, string $second): float
    {
        $a = self::oklab($first);
        $b = self::oklab($second);

        return sqrt(($a[0] - $b[0]) ** 2 + ($a[1] - $b[1]) ** 2 + ($a[2] - $b[2]) ** 2);
    }

    /** Verilen zemin üzerinde okunur metin rengi (siyah ya da beyaz). */
    public static function contrastingText(string $background): string
    {
        return self::luminance(self::rgb($background)) > 0.179 ? '#000000' : '#ffffff';
    }

    private static function linear(int $channel): float
    {
        $value = $channel / 255;

        return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }

    /** @return array{0: float, 1: float, 2: float} */
    private static function oklab(string $hex): array
    {
        [$r, $g, $b] = array_map(self::linear(...), self::rgb($hex));

        $l = (0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b) ** (1 / 3);
        $m = (0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b) ** (1 / 3);
        $s = (0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b) ** (1 / 3);

        return [
            0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s,
            1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s,
            0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s,
        ];
    }
}
