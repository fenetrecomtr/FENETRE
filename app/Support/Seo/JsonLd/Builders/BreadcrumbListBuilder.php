<?php

namespace App\Support\Seo\JsonLd\Builders;

/** Ekmek kırıntısı listesi; `@id` sayfa adresine bağlanır. */
final class BreadcrumbListBuilder implements JsonLdBuilder
{
    /** @param  list<array{name: string, url: string}>  $breadcrumbs */
    public function __construct(private readonly string $pageUrl, private readonly array $breadcrumbs) {}

    public function build(): ?array
    {
        if (count($this->breadcrumbs) < 2) {
            return null;
        }

        return [
            '@type' => 'BreadcrumbList',
            '@id' => $this->pageUrl.'#breadcrumb',
            'itemListElement' => array_map(fn (array $crumb, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['name'],
                'item' => $crumb['url'],
            ], $this->breadcrumbs, array_keys($this->breadcrumbs)),
        ];
    }
}
