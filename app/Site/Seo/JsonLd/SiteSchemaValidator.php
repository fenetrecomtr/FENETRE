<?php

namespace App\Site\Seo\JsonLd;

/**
 * Ağ gerektirmeyen yapısal veri doğrulaması (Google zengin sonuç zorunlu alanları). Belgedeki her düğümü ve iç içe
 * düğümleri (`offers`, `author`...) gezer; türün zorunlu alanlarından biri boşsa bulgu üretir. `JsonLdValidator`
 * temel türleri yönetici alanları için denetler; bu sınıf site sayfalarında kullanılan tüm türleri kapsar.
 */
final class SiteSchemaValidator
{
    /**
     * Tür => zorunlu alanlar.
     *
     * @var array<string, list<string>>
     */
    public const REQUIRED = [
        'Organization' => ['name', 'url'],
        'WebSite' => ['name', 'url'],
        'WebPage' => ['name', 'url'],
        'ContactPage' => ['name', 'url'],
        'AboutPage' => ['name', 'url'],
        'CollectionPage' => ['name', 'url'],
        'BreadcrumbList' => ['itemListElement'],
        'ListItem' => ['position'],
        'BlogPosting' => ['headline', 'image', 'datePublished', 'author'],
        'Article' => ['headline', 'image', 'datePublished', 'author'],
        'Person' => ['name'],
        'FAQPage' => ['mainEntity'],
        'Question' => ['name', 'acceptedAnswer'],
        'Answer' => ['text'],
        'Product' => ['name', 'offers'],
        'SoftwareApplication' => ['name', 'applicationCategory'],
        'Offer' => ['price', 'priceCurrency'],
        'AggregateOffer' => ['lowPrice', 'priceCurrency'],
        'LocalBusiness' => ['name', 'address'],
        'ItemList' => ['itemListElement'],
        'SearchAction' => ['target', 'query-input'],
    ];

    /**
     * @param  array<string, mixed>  $document  `JsonLdGraph::toArray()` çıktısı.
     * @return list<string> Bulgular (`Tür.alan` biçiminde; boşsa belge geçerli).
     */
    public function validate(array $document): array
    {
        $findings = [];

        foreach ((array) ($document['@graph'] ?? [$document]) as $node) {
            array_push($findings, ...$this->walk($node));
        }

        return array_values(array_unique($findings));
    }

    /** @return list<string> */
    private function walk(mixed $node): array
    {
        if (! is_array($node)) {
            return [];
        }

        $findings = [];

        foreach ((array) ($node['@type'] ?? []) as $type) {
            foreach (self::REQUIRED[$type] ?? [] as $field) {
                if (blank($node[$field] ?? null)) {
                    $findings[] = $type.'.'.$field;
                }
            }
        }

        // Liste öğesi bir hedef göstermelidir: ad, gömülü öğe ya da adres.
        if (in_array('ListItem', (array) ($node['@type'] ?? []), true) && blank($node['name'] ?? null) && blank($node['item'] ?? null) && blank($node['url'] ?? null)) {
            $findings[] = 'ListItem.item';
        }

        foreach ($node as $value) {
            array_push($findings, ...$this->walk($value));
        }

        return $findings;
    }
}
