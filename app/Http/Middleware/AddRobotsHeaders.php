<?php

namespace App\Http\Middleware;

use App\Support\Panel\PanelPath;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Yönetim paneli ve API yanıtlarına `X-Robots-Tag: noindex, nofollow` ekler.
 * robots.txt yalnızca taramayı engeller; bu başlık bu adreslerin başka sitelerden gelen bağlantılarla
 * arama sonuçlarında dizinlenmesini de önler. Panel yolu `PanelPath`'ten okunur (kodda sabit değil).
 */
class AddRobotsHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->isNonIndexable($request)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    private function isNonIndexable(Request $request): bool
    {
        return PanelPath::matches($request) || $request->is(...config('seo.noindex_paths'));
    }
}
