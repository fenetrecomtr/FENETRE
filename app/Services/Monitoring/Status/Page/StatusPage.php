<?php

namespace App\Services\Monitoring\Status\Page;

/** Durum sitesinin çizilecek bir sayfası: görünüm, başlık ve görünüm verisi. */
final readonly class StatusPage
{
    /**
     * @param  string  $view  Blade şablonu (`status.layouts.app`'i genişletir).
     * @param  string  $title  Sayfa başlığı (tarayıcı sekmesi ve `<h1>`).
     * @param  string|null  $description  Sayfa açıklaması.
     * @param  array<string, mixed>  $data  Şablon verisi.
     * @param  int  $status  HTTP durum kodu.
     * @param  bool  $indexable  Arama motorlarına açık mı (yalnız özet ve olay sayfaları)?
     * @param  list<array{name: string, url: string}>  $breadcrumbs  Mutlak adresli sayfa yolu.
     */
    public function __construct(
        public string $view,
        public string $title,
        public ?string $description = null,
        public array $data = [],
        public int $status = 200,
        public bool $indexable = false,
        public array $breadcrumbs = [],
    ) {}
}
