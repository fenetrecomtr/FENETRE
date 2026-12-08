<?php

namespace App\Services\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Gelen/yazılan ileti gövdesinin güvenli gösterimi (`symfony/html-sanitizer`).
 *
 * İzinli: p, br, a (yalnız https/mailto), listeler, blockquote, strong/em/u, code/pre, tablo.
 * Görsel (`<img>`), betik, stil, çerçeve ve olay öznitelikleri atılır; böylece uzak içerik/izleme pikseli yüklenmez.
 * Bağlantılara `rel="noopener noreferrer nofollow"` ve `target="_blank"` zorlanır.
 */
class EmailSanitizer
{
    private ?HtmlSanitizer $sanitizer = null;

    /** Temizlenmiş HTML döndürür. */
    public function sanitize(string $html): string
    {
        return trim($this->sanitizer()->sanitize($html));
    }

    /** HTML'den düz metin üretir (iletinin `body_text` karşılığı). */
    public function toPlainText(string $html): string
    {
        $html = preg_replace(['~<(script|style)\b.*?</\1>~is', '~<br\s*/?>~i', '~</(p|div|li|tr|blockquote|h[1-6])>~i'], ['', "\n", "\n"], $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);
    }

    private function sanitizer(): HtmlSanitizer
    {
        if ($this->sanitizer !== null) {
            return $this->sanitizer;
        }

        $config = (new HtmlSanitizerConfig)
            ->allowElement('a', ['href'])
            ->allowElement('p')->allowElement('br')->allowElement('ul')->allowElement('ol')->allowElement('li')
            ->allowElement('blockquote')->allowElement('strong')->allowElement('b')->allowElement('em')->allowElement('i')
            ->allowElement('u')->allowElement('code')->allowElement('pre')
            ->allowElement('table')->allowElement('thead')->allowElement('tbody')->allowElement('tr')->allowElement('th')->allowElement('td')
            ->dropElement('script')->dropElement('style')->dropElement('iframe')->dropElement('object')->dropElement('embed')
            ->allowLinkSchemes(['https', 'mailto'])
            ->allowRelativeLinks(false)
            ->allowMediaSchemes([])
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
            ->forceAttribute('a', 'target', '_blank')
            ->withMaxInputLength(500_000);

        return $this->sanitizer = new HtmlSanitizer($config);
    }
}
