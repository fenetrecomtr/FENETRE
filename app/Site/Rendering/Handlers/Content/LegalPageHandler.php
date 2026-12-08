<?php

namespace App\Site\Rendering\Handlers\Content;

use App\Enums\Cms\PageKind;

/**
 * Yasal sayfalar (gizlilik, kullanım koşulları, çerez, KVKK, künye): üstte güncelleme tarihi, sağda içindekiler,
 * yazdırma stili. Kanonik, robots ve yapısal veri değerleri panelden gelir (çekirdek işleyici üzerinden).
 */
final class LegalPageHandler extends ContentPageHandler
{
    protected function kinds(): array
    {
        return [PageKind::Privacy, PageKind::Terms, PageKind::Cookies, PageKind::Kvkk, PageKind::Impressum];
    }

    protected function view(): string
    {
        return 'site.content.legal';
    }

    protected function embedded(): bool
    {
        return true;
    }
}
