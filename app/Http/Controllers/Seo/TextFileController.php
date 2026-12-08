<?php

namespace App\Http\Controllers\Seo;

use App\Http\Controllers\Controller;
use App\Models\SeoTextFile;
use App\Support\Seo\Enums\TextFileKey;
use App\Support\Seo\Geo\SecurityTxtExpiry;
use App\Support\Seo\Geo\TextFileCache;
use App\Support\Seo\SeoEpoch;
use App\Support\Seo\SiteIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * GEO/arama motoru metin dosyalarını (robots.txt, llms.txt, security.txt vb.) veritabanından servis eder.
 * Diskten okuma yoktur: yalnızca kayıtlı ve etkin yollar yanıtlanır; süresi dolmuş security.txt 404 döner. Oturum/çerez üretilmez (bkz. routes/seo.php).
 */
class TextFileController extends Controller
{
    private const SECURITY_PATH = '.well-known/security.txt';

    public function show(Request $request, TextFileCache $cache, string $path): Response
    {
        $file = $this->publishedFile($cache, $path);

        $body = $cache->body($file);
        $etag = $cache->etag($body);

        $response = response($body, 200, [
            'Content-Type' => $file->content_type,
            'Cache-Control' => sprintf(
                'public, max-age=%d, stale-while-revalidate=%d',
                config('seo.cache_seconds'),
                config('seo.stale_while_revalidate_seconds'),
            ),
            'X-Content-Type-Options' => 'nosniff',
            'Vary' => 'Accept-Encoding',
        ]);

        $response->setEtag(trim($etag, '"'));
        // Gövde girdileri değiştiğinde sayaç anı ilerler; koşullu istekler bayat 304 almaz.
        $response->setLastModified(SeoEpoch::changedAt());
        $response->isNotModified($request);

        return $response;
    }

    /** RFC 9116: /security.txt kalıcı olarak /.well-known/security.txt adresine yönlenir; yalnızca dosya yayındayken. */
    public function securityRedirect(SiteIdentity $site, TextFileCache $cache): RedirectResponse
    {
        // Yayında olmayan (kapalı, süresi dolmuş) dosya için yönlendirme verilmez: hedef zaten 404 döner.
        $this->publishedFile($cache, self::SECURITY_PATH);

        // Hedef istek başlığından değil, ayarlı site adresinden üretilir (Host başlığı yansıtması yok).
        return redirect()->away($site->url(self::SECURITY_PATH), 301);
    }

    /** Yolu yayında olan kayıt; yayında değilse 404. */
    private function publishedFile(TextFileCache $cache, string $path): SeoTextFile
    {
        // Yol büyük/küçük harf duyarlı eşlenir: ROBOTS.TXT gibi varyantlar yinelenen içerik üretmesin.
        abort_unless($cache->isServable($path), 404);

        $file = SeoTextFile::query()->where('path', $path)->where('is_enabled', true)->first();

        abort_if($file === null, 404);

        // RFC 9116: süresi dolmuş security.txt yayımlanmaz.
        abort_if($file->key === TextFileKey::Security && app(SecurityTxtExpiry::class)->isExpired(), 404);

        return $file;
    }
}
