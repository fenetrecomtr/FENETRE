<?php

namespace App\Support\Seo\Data;

/**
 * Görünüme hazır, çözümlenmiş SEO verisi (salt okunur). Boş alanlar null/boş dizidir; Eloquent modeli değildir.
 */
final readonly class ResolvedSeo
{
    /**
     * @param  array{type: string, title: string, description: string, url: string, siteName: string, locale: string, localeAlternates: list<string>, image: array{url: string, width: ?int, height: ?int, alt: ?string}|null}  $og
     * @param  array{card: string, title: string, description: string, image: ?string, imageAlt: ?string, site: ?string, creator: ?string}  $twitter
     * @param  list<array{hreflang: string, href: string}>  $alternates
     * @param  list<array{name: string, url: string}>  $breadcrumbs
     * @param  array<string, string>  $verification  Meta adı => kod.
     */
    public function __construct(
        public string $locale,
        public string $title,
        public string $description,
        public string $canonicalUrl,
        public string $robots,
        public bool $indexable,
        public array $og,
        public array $twitter,
        public array $alternates,
        public array $breadcrumbs,
        public ?string $themeColor,
        public array $verification,
        public ?string $focusKeyword = null,
    ) {}
}
