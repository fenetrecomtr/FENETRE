<?php

namespace App\Services\Support\Portal\Data;

/** Destek portalının çizilecek bir sayfası: görünüm, başlık ve görünüm verisi (SEO yalnız `noindex` kapsamındadır). */
final readonly class PortalPage
{
    /**
     * @param  string  $view  Blade şablonu (`support.layouts.app`'i genişletir).
     * @param  string  $title  Sayfa başlığı (tarayıcı sekmesi ve `<h1>`).
     * @param  string|null  $description  Sayfa açıklaması.
     * @param  array<string, mixed>  $data  Şablon verisi.
     * @param  int  $status  HTTP durum kodu.
     * @param  list<array{name: string, url: string}>  $breadcrumbs  Mutlak adresli sayfa yolu, destek ana sayfasından başlar
     *                                                               (sitenin ana sayfası çizim hattında başa eklenir).
     * @param  string|null  $canonicalUrl  Kanonik adres; boşsa sayfanın kendi adresi. Gizli jeton taşıyan adresler (anket)
     *                                     sayfa kaynağına girmesin diye başka bir adres verir.
     */
    public function __construct(
        public string $view,
        public string $title,
        public ?string $description = null,
        public array $data = [],
        public int $status = 200,
        public array $breadcrumbs = [],
        public ?string $canonicalUrl = null,
    ) {}
}
