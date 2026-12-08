<?php

namespace App\Site\Search;

use App\Site\Settings\SiteSettings;
use Transliterator;

/**
 * Arama metnini dizinleme ve sorgu için aynı biçime getirir: küçük harf, aksan ve Türkçe harf katlama
 * (`İ ı ş ğ ü ö ç` -> `i i s g u o c`, `ß` -> `ss`, `é` -> `e`), noktalama temizliği.
 *
 * Böylece Almanca/Fransızca aksanlı yazım ile aksansız yazım aynı sonucu verir. Sorgu sözcükleri ayrıca dil başına
 * hafif bir ek kırpıcıdan geçer: Türkçe "fiyatlarımız" -> "fiyat", "ürünler" -> "urun". Kırpma yalnız sorguya
 * uygulanır; dizin metni kırpılmaz ve sözcük başı eşleşmesi (`urun%`) çekim eklerini kapsar.
 */
final class QueryNormalizer
{
    /** Katlamadan önce açıkça eşlenen harfler (Unicode ayrıştırmasının kapsamadığı biçimler). */
    private const LETTER_MAP = [
        'İ' => 'i', 'I' => 'i', 'ı' => 'i', 'ß' => 'ss', 'ẞ' => 'ss', 'æ' => 'ae', 'Æ' => 'ae',
        'œ' => 'oe', 'Œ' => 'oe', 'ø' => 'o', 'Ø' => 'o', 'ł' => 'l', 'Ł' => 'l', 'đ' => 'd', 'Đ' => 'd',
    ];

    /**
     * Dil => sondan kırpılan ekler (katlanmış biçimde, uzundan kısaya). Kırpma kalan kökün en az
     * `MIN_STEM` karakter kalmasını gerektirir; tek harflik ekler daha uzun kök ister.
     *
     * @var array<string, list<string>>
     */
    private const SUFFIXES = [
        'tr' => [
            'lerimiz', 'larimiz', 'leriniz', 'lariniz', 'lerin', 'larin', 'leri', 'lari', 'imiz', 'iniz',
            'ler', 'lar', 'miz', 'niz', 'dan', 'den', 'tan', 'ten', 'nin', 'nun', 'im', 'in', 'um', 'un',
            'de', 'da', 'te', 'ta', 'le', 'la', 'ye', 'ya', 'si', 'su', 'i', 'u', 'e', 'a',
        ],
        'en' => ['ies', 'ing', 'es', 'ed', 's'],
        'de' => ['ern', 'en', 'er', 'es', 'e', 's', 'n'],
        'fr' => ['aux', 'es', 'e', 's', 'x'],
        'nl' => ['jes', 'en', 'je', 'e', 's'],
    ];

    private const MIN_STEM = 3;

    private ?Transliterator $folder = null;

    public function __construct(private readonly SiteSettings $settings) {}

    /** Metni katlanmış, yalnız harf/rakam ve tek boşluk içeren küçük harfli biçime çevirir. */
    public function fold(string $text): string
    {
        $text = strtr(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'), self::LETTER_MAP);
        $text = mb_strtolower($text);
        $text = $this->folder()?->transliterate($text) ?: $text;
        $text = (string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Sorgunun arama sözcükleri: katlanmış, durdurma sözcüklerinden arındırılmış, kırpılmış ve tekil.
     *
     * @return list<string>
     */
    public function tokens(string $query, string $locale): array
    {
        $stopwords = array_map(fn (string $word): string => $this->fold($word), $this->settings->search_stopwords[$locale] ?? []);
        $tokens = [];

        foreach (explode(' ', $this->fold($query)) as $word) {
            if ($word === '' || in_array($word, $stopwords, true)) {
                continue;
            }

            $tokens[] = $this->stem($word, $locale);
        }

        return array_values(array_unique($tokens));
    }

    /** Hafif ek kırpıcı: en uzun eşleşen ek sökülür; kök çok kısalacaksa sözcük olduğu gibi kalır. */
    public function stem(string $word, string $locale): string
    {
        foreach (self::SUFFIXES[$locale] ?? [] as $suffix) {
            $remaining = mb_strlen($word) - mb_strlen($suffix);
            $floor = mb_strlen($suffix) === 1 ? self::MIN_STEM + 1 : self::MIN_STEM;

            if ($remaining >= $floor && str_ends_with($word, $suffix)) {
                return mb_substr($word, 0, $remaining);
            }
        }

        return $word;
    }

    /** Katlama dönüştürücüsü (intl yoksa yalnız harf eşleme ve küçük harf uygulanır). */
    private function folder(): ?Transliterator
    {
        return $this->folder ??= Transliterator::create('NFD; [:Nonspacing Mark:] Remove; NFC') ?: null;
    }
}
