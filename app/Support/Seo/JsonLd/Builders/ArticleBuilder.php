<?php

namespace App\Support\Seo\JsonLd\Builders;

use App\Support\Seo\SiteIdentity;

/** Makale/blog yazısı düğümü; başlık Google sınırı olan 110 karakterle kesilir. */
final class ArticleBuilder implements JsonLdBuilder
{
    /**
     * @param  list<string>  $images  Mutlak görsel adresleri.
     * @param  array{name: string, url?: string}|null  $author
     */
    public function __construct(
        private readonly SiteIdentity $site,
        private readonly string $pageUrl,
        private readonly string $headline,
        private readonly string $datePublished,
        private readonly string $dateModified,
        private readonly array $images = [],
        private readonly ?array $author = null,
        private readonly string $type = 'Article',
        private readonly ?string $section = null,
        private readonly ?int $wordCount = null,
    ) {}

    public function build(): array
    {
        return [
            '@type' => $this->type,
            '@id' => $this->pageUrl.'#article',
            'headline' => mb_substr($this->headline, 0, 110),
            'image' => $this->images,
            'datePublished' => $this->datePublished,
            'dateModified' => $this->dateModified,
            'author' => $this->author ? ['@type' => 'Person', 'name' => $this->author['name'], 'url' => $this->author['url'] ?? null] : null,
            'publisher' => ['@id' => $this->site->url('#organization')],
            'mainEntityOfPage' => ['@id' => $this->pageUrl.'#webpage'],
            'articleSection' => $this->section,
            'wordCount' => $this->wordCount,
        ];
    }
}
