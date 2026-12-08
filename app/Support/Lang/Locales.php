<?php

namespace App\Support\Lang;

use Illuminate\Support\HtmlString;

/**
 * Desteklenen dillere tek erişim noktası. Dil listesi yalnızca config/locales.php'den okunur;
 * kodun başka hiçbir yerinde dil kodu sabitlenmez.
 */
final class Locales
{
    /** @return array<string, string> Dil kodu => kendi dilindeki ad. */
    public static function supported(): array
    {
        return config('locales.supported');
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(self::supported());
    }

    public static function source(): string
    {
        return config('locales.source');
    }

    public static function default(): string
    {
        return config('locales.default');
    }

    public static function fallback(): string
    {
        return config('locales.fallback');
    }

    /**
     * Kaynak dil dışındaki diller: çevirisi yapılması gerekenler.
     *
     * @return list<string>
     */
    public static function translated(): array
    {
        return array_values(array_diff(self::codes(), [self::source()]));
    }

    /** Dilin ISO 3166-1 bölge kodu (örn. en => US); tanımsızsa dil kodunun büyük harfli hali. */
    public static function region(string $locale): string
    {
        return config("locales.regions.{$locale}") ?? strtoupper($locale);
    }

    /** Dilin tarih biçimi (PHP date); tanımsızsa ISO biçimi. Dil verilmezse etkin uygulama dili. */
    public static function dateFormat(?string $locale = null): string
    {
        return config('locales.date_formats.'.($locale ?? app()->getLocale())) ?? 'Y-m-d';
    }

    /** Dilin tarih + saat biçimi (24 saat); isteğe bağlı saniyeli. */
    public static function dateTimeFormat(?string $locale = null, bool $withSeconds = false): string
    {
        return self::dateFormat($locale).($withSeconds ? ' H:i:s' : ' H:i');
    }

    public static function isSupported(string $locale): bool
    {
        return array_key_exists($locale, self::supported());
    }

    public static function name(string $locale): string
    {
        return self::supported()[$locale] ?? $locale;
    }

    /**
     * Dil adını kendi dilinin işaretlemesiyle (lang özniteliği) döndürür. Büyük harfe çeviren stillerde
     * ("English" -> "ENGLISH") arayüz diline göre değil adın kendi diline göre çevrilmesini sağlar;
     * aksi halde Türkçe arayüzde noktalı "İ" oluşur.
     */
    public static function markedName(string $locale): HtmlString
    {
        return new HtmlString('<span lang="'.e($locale).'">'.e(self::name($locale)).'</span>');
    }

    /**
     * Dil adı yer tutucusu (:locale) içeren çeviriyi, yalnızca dil adı işaretli olacak şekilde güvenli HTML'e çevirir.
     * Çeviri metni (panelden düzenlenebilir) kaçırılır; yalnızca dil adı işaretlemesi ham kalır.
     *
     * @param  array<string, scalar>  $replace  :locale dışındaki yer tutucular
     */
    public static function markedSentence(string $key, string $locale, array $replace = []): HtmlString
    {
        $marker = "\u{E000}";

        return new HtmlString(str_replace($marker, self::markedName($locale)->toHtml(), e(__($key, [...$replace, 'locale' => $marker]))));
    }
}
