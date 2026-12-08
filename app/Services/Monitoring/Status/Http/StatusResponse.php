<?php

namespace App\Services\Monitoring\Status\Http;

use App\Services\Monitoring\Status\StatusCache;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/** Halka açık yanıtların önbellek başlıkları: kısa ömürlü paylaşımlı önbellek, ETag ve koşullu (304) yanıt. */
final class StatusResponse
{
    /** Önbelleğe alınabilir bir gövdeyi uygun başlıklarla (gerekirse 304) döndürür. */
    public static function cacheable(Request $request, string $body, string $contentType): Response
    {
        $response = response($body, 200, ['Content-Type' => $contentType]);
        $response->setEtag(md5($body));
        $response->headers->set('Cache-Control', 'public, max-age='.StatusCache::TTL_SECONDS);
        $response->isNotModified($request);

        return $response;
    }

    /** Kişiye özel ya da durum değiştiren yanıtlar önbelleğe alınmaz. */
    public static function private(SymfonyResponse $response): SymfonyResponse
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
