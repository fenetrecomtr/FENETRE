<?php

namespace App\Http\Middleware;

use App\Site\Pwa\SiteServiceWorker;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as BaseResponse;

/**
 * Genel site yüzeyinin `/sw.js` isteğini site hizmet işçisiyle yanıtlar (panel işçisi bundan etkilenmez).
 * Site uygulaması kapalıysa istek değişmeden panel denetleyicisine gider; o da eski kurulumları temizleyen betiği döner.
 */
final class SiteServiceWorkerScript
{
    /** Yönettiği rota (`routes/pwa.php`). */
    private const ROUTE = 'pwa.site.sw';

    public function __construct(private readonly SiteServiceWorker $worker) {}

    public function handle(Request $request, Closure $next): BaseResponse
    {
        if ($request->route()?->getName() !== self::ROUTE || ! $this->worker->enabled()) {
            return $next($request);
        }

        $script = $this->worker->script();

        $response = new Response($script, 200, [
            'Content-Type' => 'text/javascript; charset=utf-8',
            // Betik her denetimde doğrulanır; değişince tarayıcı yeni sürümü kurar.
            'Cache-Control' => 'no-cache, max-age=0',
            'Service-Worker-Allowed' => '/',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        $response->setEtag(md5($script));
        $response->isNotModified($request);

        return $response;
    }
}
