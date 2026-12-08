<?php

namespace App\Site\Rendering\Sections\Content\Support;

use App\Site\Blocks\RichTextSanitizer;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SiteLinks;
use Dom\Element;
use Dom\HTMLDocument;

/**
 * Zengin metin HTML'ini yayına hazırlar (sunucu tarafı; JavaScript gerekmez):
 *
 *  - Beyaz listeyle yeniden temizler (yazma anında temizlenmiş olsa da, panelden gelen her HTML basılmadan önce süzülür).
 *  - Bağlantıları `SiteLinks` ile dil-doğru ve güvenli biçime getirir; güvensiz hedefin `href` değeri kaldırılır.
 *  - 2-4. düzey başlıklara sayfada tekil kimlik ekler ve içindekiler maddelerini döküme kaydeder.
 *  - Tabloları, dar ekranda yatay kaydırılabilen ve gerektiğinde odaklanabilen bir bölgeye sarar.
 */
final class RichContent
{
    public function __construct(
        private readonly RichTextSanitizer $sanitizer,
        private readonly SiteLinks $links,
        private readonly HeadingOutline $outline,
    ) {}

    /**
     * @param  bool  $headings  Başlıklara kimlik eklensin ve içindekiler dökümüne yazılsın mı (SSS cevabında hayır).
     */
    public function prepare(string $html, SiteContext $context, bool $headings = true): string
    {
        $clean = $this->sanitizer->clean($html);

        if ($clean === '') {
            return '';
        }

        $document = HTMLDocument::createFromString('<body>'.$clean.'</body>', LIBXML_NOERROR, 'UTF-8');

        $this->rewriteLinks($document, $context);

        if ($headings) {
            $this->anchorHeadings($document, $context);
        }

        $this->wrapTables($document, $context);

        return trim($document->body->innerHTML);
    }

    /** Düz metin (etiket içermeyen) cevabı paragraflara çevirir; HTML ise olduğu gibi bırakır. */
    public function paragraphs(string $text): string
    {
        $text = trim($text);

        if ($text === '' || $text !== strip_tags($text)) {
            return $text;
        }

        $blocks = preg_split('/\R{2,}/', $text) ?: [];

        return implode('', array_map(fn (string $block): string => '<p>'.nl2br(e(trim($block)), false).'</p>', $blocks));
    }

    /** Başlıktaki görünür metin: etiketsiz, boşlukları sadeleşmiş. */
    private function headingText(Element $heading): string
    {
        // ASCII boşluklar sadeleşir; bölünmez boşluk (U+00A0 / U+202F) korunur.
        return trim((string) preg_replace('/[ \t\r\n\f]+/', ' ', (string) $heading->textContent), " \t\r\n\f");
    }

    private function rewriteLinks(HTMLDocument $document, SiteContext $context): void
    {
        foreach ($document->querySelectorAll('a[href]') as $anchor) {
            $link = $this->links->resolve((string) $anchor->getAttribute('href'), $context->locale);

            if ($link === null) {
                $anchor->removeAttribute('href');

                continue;
            }

            $anchor->setAttribute('href', $link->href);

            foreach ($link->attributes() as $name => $value) {
                $anchor->setAttribute($name, $value);
            }
        }
    }

    private function anchorHeadings(HTMLDocument $document, SiteContext $context): void
    {
        $scope = $this->outline->for($context);

        foreach ($document->querySelectorAll('h2, h3, h4') as $heading) {
            $text = $this->headingText($heading);

            if ($text === '') {
                continue;
            }

            $id = $scope->claim($text);
            $heading->setAttribute('id', $id);
            $scope->register($id, $text, (int) substr($heading->localName, 1));
        }
    }

    private function wrapTables(HTMLDocument $document, SiteContext $context): void
    {
        $label = __('site_sections_content.table_label', [], $context->locale);

        foreach ($document->querySelectorAll('table') as $table) {
            $wrapper = $document->createElement('div');
            $wrapper->setAttribute('class', 'ui-prose-scroll');
            $wrapper->setAttribute('role', 'region');
            $wrapper->setAttribute('aria-label', $label);
            $wrapper->setAttribute('x-data', 'uiTableScroll');

            $table->parentNode?->replaceChild($wrapper, $table);
            $wrapper->appendChild($table);
        }
    }
}
