<?php

namespace App\Site\Rendering\Sections;

use App\Site\Rendering\SiteContext;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Bir CMS bloğunu (`App\Site\Blocks\*Block`) tasarım sistemi bileşenine eşleyen sınıf.
 *
 * Eşleyiciler `App\Site\Rendering\Sections\**` altına konur ve `SectionMapperRegistry` tarafından dizinden otomatik
 * bulunur. Eşleyici yalnız blok verisini (`$data`) bileşene çevirir; ortak alanlar (anchor, spacing, background,
 * görünürlük penceresi) `BlockRenderer` tarafından tek yerde uygulanır. Görünür metin lang dosyalarından, bağlantılar
 * `SiteLinks` üzerinden gelir.
 */
interface SectionMapper
{
    /** Eşlediği blok anahtarı (`Block::key()`: `hero`, `cta_banner`...). */
    public function key(): string;

    /**
     * Bloğu HTML'e çevirir.
     *
     * @param  array<string, mixed>  $data  Doğrulanmış blok verisi.
     */
    public function render(array $data, SiteContext $context): Htmlable|string;
}
