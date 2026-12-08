<?php

namespace App\Site\Seo\Markdown;

use App\Site\Blocks\BlockWindow;
use App\Site\Settings\SiteSettings;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sayfanın Markdown ikizini HTTP yanıtına çevirir. İki kapıdan kullanılır: `.md` adresi (`/iletisim.md`) ve aynı HTML
 * adresine `Accept: text/markdown` ile gelen istek. Çift içerik sayılmasın diye `noindex` yanıtlanır ve `Link: rel=canonical`
 * ile HTML sayfaya bağlanır. Yanıt `ETag`/`Last-Modified` taşır, koşullu isteğe 304 döner; her iki kapıda `Vary: Accept`.
 * Taslak, arşiv, `noindex` ve yardımcı sayfa için 404 verilir.
 */
final class MarkdownResponder
{
    public function __construct(
        private readonly MarkdownTwin $twin,
        private readonly SiteSettings $settings,
        private readonly BlockWindow $window,
    ) {}

    /** @param  string  $path  Dil köküne göre yol (`.md` uzantısı olmadan); dil kökü boş dizgedir. */
    public function respond(Request $request, string $locale, string $path): Response
    {
        // Markdown ikizi sayfalanmaz: `?page=N` ile ikinci bir adres üretilmez.
        $document = $request->query->has('page') ? null : $this->twin->build($locale, $path);

        abort_if($document === null, 404);

        $response = response($document->body, 200, [
            'Content-Type' => MarkdownNegotiator::MEDIA_TYPE.'; charset=UTF-8',
            'X-Robots-Tag' => 'noindex',
            'Link' => '<'.$document->canonical.'>; rel="canonical"',
            'Content-Language' => $locale,
            'Vary' => 'Accept',
        ]);

        $response->setPublic();
        $response->setMaxAge($this->settings->cache_max_age);
        $response->setEtag(md5($document->body));

        if ($document->modified !== null) {
            $response->setLastModified(max($document->modified, $this->window->lastChange() ?? $document->modified));
        }

        $response->isNotModified($request);

        return $response;
    }
}
