<?php

namespace App\Site\Rendering\Sections\Marketing\Support;

use App\Models\Cms\CatalogProfile;
use App\Models\Cms\Page;
use App\Site\Blocks\BlockWindow;
use App\Site\Rendering\SiteContext;

/**
 * Giriş (hero) bloğunun sayfanın tek H1'ini üretip üretmeyeceğine karar verir.
 *
 * Kural `PageHandler` ile aynıdır: sayfanın ya da katalog profilinin görünen İLK bloğu `hero` ise sayfa başlığı basılmaz
 * ve H1 hero'dadır; hero daha aşağıdaysa sayfa başlığı zaten H1'dir ve hero H2 olur. Yazıda başlığı kendi işleyicisi basar,
 * hero H2'dir. Bağlamsız (konu yok) kullanımda hero tek başına sayfadır ve H1 üretir.
 */
final class EntryHeading
{
    /** Hero'nun başlık etiketi: `h1` ya da `h2`. */
    public static function tag(SiteContext $context): string
    {
        return self::isEntry($context) ? 'h1' : 'h2';
    }

    private static function isEntry(SiteContext $context): bool
    {
        $subject = $context->subject;

        if ($subject === null) {
            return true;
        }

        if (! $subject instanceof Page && ! $subject instanceof CatalogProfile) {
            return false;
        }

        $translation = $context->preview ? $subject->translationFor($context->locale) : $subject->publishedTranslationFor($context->locale);
        $blocks = app(BlockWindow::class)->forContext((array) $translation?->blocks, $context);

        return ($blocks[0]['type'] ?? null) === 'hero';
    }
}
