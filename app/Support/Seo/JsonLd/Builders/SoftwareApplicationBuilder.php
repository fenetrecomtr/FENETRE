<?php

namespace App\Support\Seo\JsonLd\Builders;

/** Yazılım ürünü tanıtım sayfaları için SoftwareApplication düğümü. */
final class SoftwareApplicationBuilder implements JsonLdBuilder
{
    /** @param  list<string>  $features */
    public function __construct(
        private readonly string $pageUrl,
        private readonly string $name,
        private readonly ?string $description = null,
        private readonly array $features = [],
        private readonly string $category = 'BusinessApplication',
        private readonly string $operatingSystem = 'Web',
    ) {}

    public function build(): array
    {
        return [
            '@type' => 'SoftwareApplication',
            '@id' => $this->pageUrl.'#software',
            'name' => $this->name,
            'description' => $this->description,
            'applicationCategory' => $this->category,
            'operatingSystem' => $this->operatingSystem,
            'featureList' => $this->features,
            'url' => $this->pageUrl,
        ];
    }
}
