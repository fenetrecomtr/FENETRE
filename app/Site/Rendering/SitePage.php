<?php

namespace App\Site\Rendering;

use App\Support\Seo\Data\PageSeoInput;
use Carbon\CarbonInterface;

/**
 * Bir işleyicinin ürettiği sayfa: şablon + veri + SEO girdisi. İşleyici HTML üretmez; yerleşim, meta etiketleri,
 * hreflang ve JSON-LD çizimini `SiteRenderer` bu nesneden yapar.
 */
final readonly class SitePage
{
    /**
     * @param  string  $view  Blade şablonu adı (`site.layouts.app`'i genişletir).
     * @param  array<string, mixed>  $data  Şablon verisi.
     * @param  PageSeoInput  $seo  Sayfanın SEO girdisi; boş alanlar şablon ve site varsayılanlarından tamamlanır.
     * @param  string  $schemaType  Sayfa düğümünün schema.org türü (`WebPage`, `ContactPage`, `CollectionPage`...).
     * @param  list<array<string, mixed>>  $jsonLdNodes  Sayfaya özgü ek yapısal veri düğümleri (`@id` ile birleşir).
     * @param  list<array{name: string, url: string}>  $breadcrumbs  Ekmek kırıntısı (mutlak adresli); boşsa `$seo` içindeki kullanılır.
     * @param  array<string, string>  $alternates  Dil => site yolu: sayfanın yayımda olduğu tüm diller (dil değiştirici kaynağı).
     * @param  int  $status  HTTP durum kodu.
     * @param  bool  $cacheable  Sunucu tarafı sayfa önbelleğine ve paylaşımlı önbelleğe girebilir mi?
     */
    public function __construct(
        public string $view,
        public array $data,
        public PageSeoInput $seo,
        public string $schemaType = 'WebPage',
        public array $jsonLdNodes = [],
        public array $breadcrumbs = [],
        public ?CarbonInterface $lastModified = null,
        public array $alternates = [],
        public int $status = 200,
        public bool $cacheable = true,
    ) {}

    /** Aynı sayfa, başka durum koduyla (hatalı form yeniden çizimi gibi). */
    public function withStatus(int $status): self
    {
        return new self(
            $this->view, $this->data, $this->seo, $this->schemaType, $this->jsonLdNodes, $this->breadcrumbs,
            $this->lastModified, $this->alternates, $status, $this->cacheable,
        );
    }
}
