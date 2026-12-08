<?php

namespace App\Support\Seo\Geo\Sources;

use App\Support\Seo\Data\LlmsItem;
use App\Support\Seo\SiteIdentity;

/** llms dosyalarına bölüm sağlayan içerik kaynağı; genel site içerik türleri bunu kaydeder. */
interface ContentSource
{
    /** Ayardaki "llms_include_sections" listesinde kullanılan kararlı anahtar. */
    public function key(): string;

    public function label(string $locale): string;

    /** @return iterable<LlmsItem> */
    public function items(string $locale, SiteIdentity $site): iterable;
}
