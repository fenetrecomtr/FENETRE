<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Site\Rendering\PageResponder;
use App\Site\Rendering\ResolveSiteLocale;
use App\Site\Routing\SafeInternalPath;
use App\Site\Routing\SiteUrlPolicy;
use App\Site\Seo\Markdown\MarkdownNegotiator;
use App\Site\Seo\Markdown\MarkdownResponder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Genel site sayfa yakalayıcısı (kök dahil tüm içerik adresleri; `routes/site.php` içinde en sonda).
 *
 * Dil yol önekinden çıkar (ana dil öneksiz). Eğik çizgisiz adres YÖNLENDİRİLMEZ: aynı sayfa doğrudan 200 ile sunulur;
 * kanonik adres her zaman küçük harfli ve sonu `/` olandır (çift eğik çizgi ve büyük harf `ResolveSiteLocale` içinde 404). Dosya benzeri yollar
 * (`.` içeren son parça: `robots.txt`, varlıklar) sayfa çözümüne girmez, veritabanına inmeden 404 verir.
 * `Accept: text/markdown` isteği aynı adreste Markdown ikizini alır. Gerisini `PageResponder` yürütür.
 */
final class SiteController extends Controller
{
    /** Bağımlılıklar yöntem enjeksiyonuyla her istekte yeniden çözülür (denetleyici örneği istekler arasında yeniden kullanılabilir). */
    public function __invoke(
        Request $request,
        PageResponder $responder,
        SiteUrlPolicy $policy,
        MarkdownNegotiator $negotiator,
        MarkdownResponder $markdown,
    ): Response {
        // Kontrol karakteri (CR/LF, NUL...) ya da ters eğik çizgi içeren adres yönlendirme başlığına yazılamaz:
        // düz 404 verilir. Denetim ham yolda yapılır; normalleştirme kenardaki boşluk benzeri karakterleri sessizce kırpardı.
        abort_unless(SafeInternalPath::isSafe('/'.ltrim($request->decodedPath(), '/')), 404);

        $locale = (string) $request->attributes->get(ResolveSiteLocale::LOCALE);
        $path = (string) $request->attributes->get(ResolveSiteLocale::PATH);

        abort_if($policy->isFileLike($path), 404);

        if ($negotiator->wants($request)) {
            return $markdown->respond($request, $locale, $path);
        }

        return $responder->respond($request, $locale, $path);
    }
}
