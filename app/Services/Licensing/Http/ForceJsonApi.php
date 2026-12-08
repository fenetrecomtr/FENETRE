<?php

namespace App\Services\Licensing\Http;

use App\Services\Licensing\Exceptions\LicenseApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lisans API'sinin biçim kapısı: yalnızca küçük (en çok 4 KB), geçerli bir JSON nesnesi kabul eder ve
 * cevabın her zaman JSON olmasını sağlar; ham (kırpılmamış) gövdeyi geri yükler. İş doğrulaması (alan biçimleri) Form Request'tedir.
 */
final class ForceJsonApi
{
    /** İstemci gövdesi en çok bu kadar bayt olabilir (gerçek istekler yüzlerce bayttır). */
    public const MAX_BODY_BYTES = 4096;

    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        // POST dışı yöntemler denetleyicide 405 alır; gövde denetimi yalnızca POST için anlamlıdır.
        if ($request->isMethod('POST')) {
            $this->assertWellFormedBody($request);
        }

        return $next($request);
    }

    private function assertWellFormedBody(Request $request): void
    {
        if (! $request->isJson()) {
            throw LicenseApiException::unsupportedMediaType();
        }

        $body = $request->getContent();

        if (strlen($body) > self::MAX_BODY_BYTES) {
            throw LicenseApiException::payloadTooLarge();
        }

        $decoded = json_decode($body, true);

        if (! is_array($decoded) || ($decoded !== [] && array_is_list($decoded))) {
            throw LicenseApiException::malformedJson();
        }

        // Genel `TrimStrings`/`ConvertEmptyStringsToNull` katmanları gövdeyi çoktan değiştirdi. Sözleşme gereği anahtar
        // özeti ve alan adı yankısı istemcinin GÖNDERDİĞİ ham değerden türer; bu yüzden ham gövde geri yüklenir.
        $request->json()->replace($decoded);
    }
}
