<?php

namespace App\Support\DesignSystem;

/**
 * Section başlık düzeylerinin tek kaynağı (tüm `x-ui.section.*` bileşenleri bunu kullanır).
 *
 * Bölüm başlığı yalnız h2 ya da h3 olabilir; bölüm içi alt başlıklar bir alt seviyeye (h4'e kadar), onların altındakiler
 * bir sonrakine iner. Böylece belge anahattı hiçbir bileşende düzey atlamaz ve h6'yı aşmaz.
 */
final class SectionHeading
{
    /** İzin verilen bölüm başlığı etiketleri; ilki varsayılandır. */
    public const TAGS = ['h2', 'h3'];

    /** Bölüm başlığı etiketini doğrular; bilinmeyen değer `h2` olur. */
    public static function tag(?string $tag): string
    {
        return in_array($tag, self::TAGS, true) ? $tag : self::TAGS[0];
    }

    /** Etiketin sayısal düzeyini verir (`h3` -> 3); `x-ui.heading` bileşeninin `level` değeridir. */
    public static function level(string $tag): int
    {
        return (int) substr($tag, 1);
    }

    /**
     * Verilen etiketin `$steps` düzey altındaki başlık etiketini verir (en çok h6).
     *
     * @param  string  $tag  Başlangıç etiketi (h1-h6)
     */
    public static function below(string $tag, int $steps = 1): string
    {
        return 'h'.min(6, (int) substr($tag, 1) + max(0, $steps));
    }
}
