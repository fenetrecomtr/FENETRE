<?php

namespace App\Site\Forms;

use App\Site\Rendering\PageAssets;
use App\Site\Rendering\SiteContext;
use Illuminate\Support\HtmlString;

/**
 * Site formlarının stil ve betik bağlantıları. Form, blok olarak (kabuktan önce) ya da iletişim sayfasının varsayılan formu
 * olarak çizilebilir; bağlantılar sayfada bir kez basılır (bkz. `PageAssets`), ikinci form yeni bağlantı üretmez.
 */
final class FormAssets
{
    /** Vite giriş dosyaları: form iyileştirmesi (stiller tasarım sistemindedir, ayrı stil girişi yoktur). */
    private const ENTRIES = [
        'resources/js/entries/site-forms.js',
    ];

    public function __construct(private readonly PageAssets $assets) {}

    /** Sayfadaki ilk çağrıda bağlantılar, sonrakilerde boş. */
    public function tags(SiteContext $context): HtmlString
    {
        return $this->assets->tags($context, 'forms', self::ENTRIES);
    }
}
