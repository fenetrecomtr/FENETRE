<?php

namespace App\Site\Blocks;

use App\Site\Routing\SafeInternalPath;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Editör HTML'ini beyaz listeyle temizler (XSS savunması yazma anında): betik, olay işleyicisi ve güvensiz
 * bağlantı şemaları atılır; dış bağlantılara `rel="noopener noreferrer"` eklenir. Sonuç güvenle basılabilir.
 */
final class RichTextSanitizer
{
    private ?HtmlSanitizer $sanitizer = null;

    public function clean(string $html): string
    {
        $clean = trim($this->sanitizer()->sanitize($html));

        // Protokol-göreli (`//alan`) ve tarayıcıların `//` gibi okuduğu (`/\alan`) bağlantılar göreli sayılıp serbest
        // kalır ama başka alan adına çıkar; hedefsiz bırakılır. Karar, öznitelik çözüldükten sonra verilir.
        return (string) preg_replace_callback(
            '#\shref="([^"]*)"#i',
            fn (array $match): string => $this->isOpenRedirect(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5)) ? '' : $match[0],
            $clean,
        );
    }

    /** Kökten başlayıp ikinci karakteri `/` ya da `\` olan ya da kontrol karakteri taşıyan hedef. */
    private function isOpenRedirect(string $href): bool
    {
        return preg_match('#^\s*[/\\\\][/\\\\]#', $href) === 1 || (str_starts_with($href, '/') && ! SafeInternalPath::isSafe($href));
    }

    private function sanitizer(): HtmlSanitizer
    {
        return $this->sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowElement('h2')->allowElement('h3')->allowElement('h4')
                ->allowElement('p')->allowElement('br')->allowElement('hr')
                ->allowElement('ul')->allowElement('ol')->allowElement('li')
                ->allowElement('strong')->allowElement('em')->allowElement('b')->allowElement('i')
                ->allowElement('blockquote')->allowElement('code')->allowElement('pre')
                ->allowElement('a', ['href', 'title'])
                ->allowElement('table')->allowElement('thead')->allowElement('tbody')->allowElement('tr')
                ->allowElement('th', ['scope'])->allowElement('td')
                ->allowRelativeLinks()
                ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
                ->forceAttribute('a', 'rel', 'noopener noreferrer'),
        );
    }
}
