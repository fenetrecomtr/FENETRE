<?php

namespace App\Support\Seo\JsonLd\Builders;

use App\Support\Seo\Data\ResolvedSeo;
use App\Support\Seo\SiteIdentity;

/** Sayfa düğümü: alt tür (WebPage, AboutPage, ContactPage, CollectionPage, FAQPage), site ve kırıntı bağlantılı. */
final class WebPageBuilder implements JsonLdBuilder
{
    public function __construct(
        private readonly SiteIdentity $site,
        private readonly ResolvedSeo $seo,
        private readonly string $locale,
        private readonly string $type = 'WebPage',
        private readonly ?string $datePublished = null,
        private readonly ?string $dateModified = null,
    ) {}

    public function build(): array
    {
        $url = $this->seo->canonicalUrl;

        return [
            '@type' => $this->type,
            '@id' => $url.'#webpage',
            'url' => $url,
            'name' => $this->seo->title,
            'description' => $this->seo->description,
            'inLanguage' => $this->locale,
            'isPartOf' => ['@id' => $this->site->url('#website')],
            'breadcrumb' => count($this->seo->breadcrumbs) >= 2 ? ['@id' => $url.'#breadcrumb'] : null,
            'primaryImageOfPage' => $this->seo->og['image']['url'] ?? null
                ? ['@type' => 'ImageObject', '@id' => $url.'#primaryimage', 'url' => $this->seo->og['image']['url']]
                : null,
            'datePublished' => $this->datePublished,
            'dateModified' => $this->dateModified,
        ];
    }
}
