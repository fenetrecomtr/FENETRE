<?php

namespace App\Site\Rendering\Sections\Content\Support;

use App\Site\Rendering\SiteContext;
use Illuminate\Container\Attributes\Singleton;
use WeakMap;

/**
 * Sayfa başına başlık dökümü kayıt defteri. Dökümler `SiteContext` nesnesine bağlıdır (zayıf eşleme): aynı
 * bağlamı gören eşleyiciler ve sayfa işleyicisi aynı kapsamı paylaşır, istek bitince kapsam kendiliğinden düşer;
 * bir istekteki durum diğerine sızmaz.
 */
#[Singleton]
final class HeadingOutline
{
    /** @var WeakMap<SiteContext, OutlineScope> */
    private WeakMap $scopes;

    public function __construct()
    {
        $this->scopes = new WeakMap;
    }

    public function for(SiteContext $context): OutlineScope
    {
        return $this->scopes[$context] ??= new OutlineScope($context->locale);
    }
}
