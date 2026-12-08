<?php

namespace App\Site\Seo\Sitemap;

use Carbon\CarbonInterface;

/** Site haritasındaki tek adres: mutlak adres, gerçek son değişiklik anı, dil karşılıkları ve görseller. */
final readonly class SitemapEntry
{
    /**
     * @param  array<string, string>  $alternates  hreflang => mutlak adres (kendisi ve `x-default` dahil; tek dil varsa boş).
     * @param  list<string>  $images  Mutlak görsel adresleri.
     */
    public function __construct(
        public string $loc,
        public ?CarbonInterface $lastmod,
        public array $alternates = [],
        public array $images = [],
        public ?string $changefreq = null,
        public ?string $priority = null,
    ) {}
}
