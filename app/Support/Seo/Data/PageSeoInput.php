<?php

namespace App\Support\Seo\Data;

/**
 * Bir sayfanın SEO girdisi: içerik türünün kendi değerleri ile yöneticinin sayfa bazlı geçersiz kılmaları.
 * Boş (null) alanlar şablon ve site varsayılanları zincirinden tamamlanır.
 */
final readonly class PageSeoInput
{
    /**
     * @param  string  $path  Sitenin köküne göre sayfa yolu (örn. `/plans/basic/`, `/en/plans/basic/`).
     * @param  string  $type  Şablon türü anahtarı (`page`, `post`, `plan`, `module` ...).
     * @param  array<string, string>  $alternates  Dil => yol; yalnız yayımlı dil sürümleri.
     * @param  list<array{name: string, url: string}>  $breadcrumbs
     * @param  array<string, string>  $variables  Şablon değişkenleri (`title`, `excerpt`, `category` ...).
     * @param  list<string>  $robotsExtra  Ek robots yönergeleri (`noarchive`, `nosnippet`, `noimageindex`, `notranslate`).
     */
    public function __construct(
        public string $path,
        public string $locale,
        public string $type = 'page',
        public ?string $title = null,
        public ?string $description = null,
        public ?string $canonicalUrl = null,
        public ?string $image = null,
        public ?string $imageAlt = null,
        public ?string $ogType = null,
        public ?string $ogTitle = null,
        public ?string $ogDescription = null,
        public ?string $twitterCard = null,
        public ?string $twitterTitle = null,
        public ?string $twitterDescription = null,
        public bool $noindex = false,
        public bool $nofollow = false,
        public array $alternates = [],
        public array $breadcrumbs = [],
        public array $variables = [],
        public ?string $focusKeyword = null,
        public int $page = 1,
        public array $robotsExtra = [],
    ) {}

    /**
     * Aynı girdi, başka ekmek kırıntısıyla.
     *
     * @param  list<array{name: string, url: string}>  $breadcrumbs
     */
    public function withBreadcrumbs(array $breadcrumbs): self
    {
        return new self(...[...get_object_vars($this), 'breadcrumbs' => $breadcrumbs]);
    }
}
