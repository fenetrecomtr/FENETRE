<?php

namespace App\Site\Search\Data;

use Illuminate\Support\HtmlString;

/**
 * Bir arama sonucunun gösterime hazır hâli: başlık ve özet `<mark>` vurgulu, tüm metin kaçışlıdır (HTML olarak basılması güvenlidir).
 * Sonuç sayfası ve anlık öneri aynı nesneyi kullanır.
 */
final readonly class PresentedHit
{
    public function __construct(
        public string $type,
        public string $typeLabel,
        public string $title,
        public HtmlString $titleHtml,
        public HtmlString $excerptHtml,
        public string $url,
        public ?string $trail = null,
    ) {}

    /**
     * Öneri uç noktasının JSON öğesi.
     *
     * @return array{type: string, type_label: string, title: string, title_html: string, excerpt_html: string, url: string}
     */
    public function toSuggestion(): array
    {
        return [
            'type' => $this->type,
            'type_label' => $this->typeLabel,
            'title' => $this->title,
            'title_html' => (string) $this->titleHtml,
            'excerpt_html' => (string) $this->excerptHtml,
            'url' => $this->url,
        ];
    }
}
