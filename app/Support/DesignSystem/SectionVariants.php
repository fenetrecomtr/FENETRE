<?php

namespace App\Support\DesignSystem;

/**
 * Section bileşenlerinin seçenek listelerinin TEK tanımı: Blade bileşenleri değerlerini buradan doğrular
 * (`ComponentVariants`), manifest (`Manifest/Sections`) aynı listeleri buradan okur. Section başlık etiketi
 * `SectionHeading` sözleşmesindedir; yalnız H1 üretebilen hero'ların etiket listesi buradadır.
 */
final class SectionVariants
{
    private const HERO_HEADINGS = ['h1', 'h2', 'h3'];

    /** `section.eksen` => izinli değerler (ilki varsayılan). */
    private const OPTIONS = [
        'cta-band.tone' => ['brand', 'muted'],
        'cta-band.variant' => ['band', 'footer'],
        'feature-bento.span' => ['base', 'wide', 'tall', 'hero'],
        'feature-bento.tone' => ['default', 'brand', 'muted'],
        'feature-split.position' => ['right', 'left'],
        'hero-manifesto.headingTag' => self::HERO_HEADINGS,
        'hero-product.headingTag' => self::HERO_HEADINGS,
        'hero-system.headingTag' => self::HERO_HEADINGS,
        'logo-wall-marquee.speed' => ['base', 'slow', 'fast'],
    ];

    /**
     * Eksenin izinli değerleri.
     *
     * @return list<string>
     */
    public static function allowed(string $axis): array
    {
        return self::OPTIONS[$axis];
    }

    /** Ekseni doğrular; boş değer listenin ilkidir. */
    public static function option(string $axis, ?string $value): string
    {
        [$section, $name] = explode('.', $axis, 2);

        return ComponentVariants::pick('x-ui.section.'.$section, $name, $value, self::OPTIONS[$axis], self::OPTIONS[$axis][0]);
    }
}
