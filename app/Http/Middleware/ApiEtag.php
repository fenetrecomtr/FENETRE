<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Başarılı GET yanıtlarına güçlü olmayan (weak) ETag ekler ve `If-None-Match` eşleşirse 304 döner.
 * Yanıtlar kişiye özel olduğundan paylaşılan önbelleğe girmez (`no-store`); ETag yalnız koşullu istek tasarrufudur.
 */
class ApiEtag
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Cache-Control', 'no-store, private');

        if (! $request->isMethodSafe() || $response->getStatusCode() !== 200 || ! is_string($response->getContent())) {
            return $response;
        }

        $etag = 'W/"'.sha1((string) $response->getContent()).'"';
        $response->headers->set('ETag', $etag);

        if ($this->matches($request, $etag)) {
            $response->setNotModified();
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    /** `If-None-Match` listesinde bu etiket (ya da `*`) var mı? */
    private function matches(Request $request, string $etag): bool
    {
        $header = (string) $request->headers->get('If-None-Match', '');

        if ($header === '') {
            return false;
        }

        foreach (explode(',', $header) as $candidate) {
            $candidate = trim($candidate);

            if ($candidate === '*' || $candidate === $etag || 'W/'.$candidate === $etag) {
                return true;
            }
        }

        return false;
    }
}
