<?php

namespace App\Site\Catalog;

use App\Site\Rendering\PageAssets;
use App\Site\Rendering\SiteContext;
use Illuminate\Support\HtmlString;

/**
 * Katalog bloklarının stil dosyası. Bloklar sayfa kabuğu çizilmeden önce kendi görünümlerini üretir (başka sayfa türlerinde
 * de kullanılabilir), bu yüzden kabuğun `<head>` kümesine yazamazlar; stil bağlantısı ilk katalog bloğunun işaretlemesiyle
 * gelir ve sayfa başına yalnız bir kez basılır (bkz. `PageAssets`).
 */
final class CatalogAssets
{
    /** Vite giriş dosyası. */
    private const ENTRY = 'resources/css/entries/site-catalog.css';

    public function __construct(private readonly PageAssets $assets) {}

    /** Sayfadaki ilk çağrıda stil bağlantısı, sonrakilerde boş. */
    public function tags(SiteContext $context): HtmlString
    {
        return $this->assets->tags($context, 'catalog', [self::ENTRY]);
    }
}
