<?php

namespace App\Support\Seo\JsonLd\Builders;

use App\Support\Seo\SiteIdentity;

/** Site düğümü (`/#website`); arama adresi verilirse SearchAction eklenir (yalnız site araması varsa). */
final class WebSiteBuilder implements JsonLdBuilder
{
    /** @param  string|null  $searchUrlTemplate  `{search_term_string}` yer tutuculu mutlak adres. */
    public function __construct(
        private readonly SiteIdentity $site,
        private readonly string $locale,
        private readonly ?string $searchUrlTemplate = null,
    ) {}

    public function build(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => $this->site->url('#website'),
            'name' => $this->site->name(),
            'url' => $this->site->url('/'),
            'inLanguage' => $this->locale,
            'publisher' => ['@id' => $this->site->url('#organization')],
            'potentialAction' => $this->searchUrlTemplate ? [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $this->searchUrlTemplate],
                'query-input' => 'required name=search_term_string',
            ] : null,
        ];
    }
}
