<?php

namespace App\Site\Seo;

use Closure;

/**
 * Bir sayfanın hreflang kümesini süzen tek kural (içerik ve sınıflandırma sayfaları ortak kullanır): bu dil sürümü
 * kümeden çıkarılmışsa (`hreflang_exclude`) hiçbir şey yazılmaz; başka dillerden çıkarılanlar ya da dizine kapalı
 * (ince) olanlar listeden düşer, böylece karşılıklılık korunur ve arama motorlarına noindex sürüm gösterilmez.
 */
final class HreflangSet
{
    /**
     * @param  array<string, string>  $alternates  Dil => site yolu.
     * @param  Closure(string): bool  $excluded  Dil sürümü hreflang kümesinden çıkarılmış mı.
     * @param  list<string>  $thinLocales  Yazı/içerik yetersizliğiyle dizine kapalı diller.
     * @return array<string, string>
     */
    public static function filter(array $alternates, string $current, Closure $excluded, array $thinLocales = []): array
    {
        if ($excluded($current)) {
            return [];
        }

        return array_filter(
            $alternates,
            fn (string $path, string $locale): bool => ! $excluded($locale) && ! in_array($locale, $thinLocales, true),
            ARRAY_FILTER_USE_BOTH,
        );
    }
}
