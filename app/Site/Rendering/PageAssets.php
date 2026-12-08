<?php

namespace App\Site\Rendering;

use App\Site\Catalog\PageMemo;
use Illuminate\Foundation\Vite;
use Illuminate\Support\HtmlString;

/**
 * Sayfa kabuğu çizilmeden önce üretilen blokların (katalog, iletişim formu...) stil ve betik bağlantıları.
 * Bloklar kabuğun `<head>` kümesine yazamaz; bu yüzden bağlantı ilk bloğun işaretlemesiyle gelir ve her anahtar için
 * sayfa başına yalnız bir kez basılır (aynı sayfada iki form = tek `<link>`/`<script>`).
 */
final class PageAssets
{
    public function __construct(
        private readonly Vite $vite,
        private readonly PageMemo $memo,
    ) {}

    /**
     * Sayfadaki ilk çağrıda bağlantılar, sonrakilerde boş.
     *
     * @param  string  $key  Varlık grubunun adı (örn. `catalog`, `forms`); aynı anahtar sayfada bir kez basılır.
     * @param  list<string>  $entries  Vite giriş dosyaları.
     */
    public function tags(SiteContext $context, string $key, array $entries): HtmlString
    {
        return $this->memo->claim($context, 'assets:'.$key) ? ($this->vite)($entries) : new HtmlString('');
    }
}
