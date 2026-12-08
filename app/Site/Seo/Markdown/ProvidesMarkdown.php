<?php

namespace App\Site\Seo\Markdown;

use App\Site\Rendering\SiteContext;

/**
 * HTML sayfasına bloklar dışında içerik ekleyen (liste, veri bölümü, iletişim kartı...) sayfa işleyicisi, aynı içeriği
 * Markdown ikizine de bu arayüzle verir: ikiz ile sayfa aynı veriden ve aynı görünürlük penceresinden çıkar.
 */
interface ProvidesMarkdown
{
    /** Sayfanın ikizi; sayfa bu bağlamda dizine kapalıysa (ince liste, verisiz tablo) null. */
    public function markdown(SiteContext $context): ?MarkdownContent;
}
