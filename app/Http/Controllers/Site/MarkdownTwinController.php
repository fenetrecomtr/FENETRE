<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Site\Rendering\ResolveSiteLocale;
use App\Site\Routing\PathNormalizer;
use App\Site\Seo\Markdown\MarkdownResponder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Markdown ikizleri: `/iletisim.md`, `/en/contact.md`; dil kökleri `/index.md` ve `/en/index.md`. `index` ayrılmış bir
 * slug'dır (`config/site.php`), bu yüzden gerçek bir sayfayla çakışmaz. İçerik üretimi `MarkdownResponder`dadır.
 */
final class MarkdownTwinController extends Controller
{
    public function __invoke(Request $request, MarkdownResponder $responder): Response
    {
        // Kanonik olmayan ikinci adresler 404: `/iletisim.md/` (sonda eğik çizgi) ve `/iletisim/.md` (boş ad + uzantı).
        $rawPath = $request->getPathInfo();
        abort_if(str_ends_with($rawPath, '/') || str_ends_with($rawPath, '/.md'), 404);

        $locale = (string) $request->attributes->get(ResolveSiteLocale::LOCALE);
        $path = PathNormalizer::normalize((string) $request->attributes->get(ResolveSiteLocale::PATH));

        // `.md` uzantısı atılır; `index` dil köküdür.
        $path = (string) preg_replace('/\.md$/', '', $path);

        return $responder->respond($request, $locale, $path === 'index' ? '' : $path);
    }
}
