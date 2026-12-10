<?php

namespace App\Http\Middleware;

use App\Auth\Permission;
use App\Support\Ops\ContentSecurityPolicy;
use App\Support\Ops\CspNonce;
use App\Support\Panel\PanelPath;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tüm yanıtlara güvenlik başlıklarını ekler.
 *
 * Başlıklar uygulamada tek kaynaktan üretilir (yerel ve canlı aynı davranır). Yanıtta zaten bulunan bir başlık
 * ezilmez: başka bir bileşen kasıtlı olarak ayarladıysa o geçerlidir. İçerik Güvenliği Politikası yalnızca HTML
 * yanıtlarına yazılır; panel ve herkese açık site ayrı politika ve ayrı kip (`enforce`/`report-only`/`off`) kullanır.
 * HSTS yalnız HTTPS isteklerinde ve süre yapılandırılmışsa (canlıda varsayılan) eklenir.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $this->setDefault($response, 'X-Content-Type-Options', 'nosniff');
        $this->setDefault($response, 'Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->setDefault($response, 'X-Frame-Options', 'SAMEORIGIN');
        $this->setDefault($response, 'Cross-Origin-Opener-Policy', 'same-origin');
        $this->setDefault($response, 'X-Permitted-Cross-Domain-Policies', 'none');
        $this->setDefault($response, 'Permissions-Policy', (string) config('ops.security_headers.permissions_policy'));

        // PHP'nin kendi `X-Powered-By` başlığı yanıt nesnesinde değil SAPI katmanındadır; ikisi de kaldırılır.
        $response->headers->remove('X-Powered-By');

        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        $this->applyHsts($request, $response);
        $this->applyContentSecurityPolicy($request, $response);
        $this->applyServerTiming($request, $response);

        return $response;
    }

    /**
     * `Server-Timing: app;dur=<ms>` yalnız hata ayıklama açıkken ya da oturumu açık, sağlık görüntüleme izinli
     * yöneticiye eklenir; ziyaretçiye zamanlama bilgisi sızdırılmaz.
     */
    private function applyServerTiming(Request $request, Response $response): void
    {
        if ($response->headers->has('Server-Timing')) {
            return;
        }

        $user = auth()->user();

        if (! config('app.debug') && ! ($user !== null && Gate::forUser($user)->allows(Permission::SystemHealthView->value))) {
            return;
        }

        $response->headers->set('Server-Timing', sprintf('app;dur=%.1f', (microtime(true) - (defined('LARAVEL_START') ? LARAVEL_START : (float) $request->server('REQUEST_TIME_FLOAT', microtime(true)))) * 1000));
    }

    /** Başlık yanıtta yoksa ekler. */
    private function setDefault(Response $response, string $name, string $value): void
    {
        if ($value !== '' && ! $response->headers->has($name)) {
            $response->headers->set($name, $value);
        }
    }

    /** HTTP Strict Transport Security: yalnız HTTPS isteğine ve pozitif süreye yazılır. */
    private function applyHsts(Request $request, Response $response): void
    {
        $maxAge = (int) config('ops.security_headers.hsts_max_age');

        if ($maxAge <= 0 || ! $request->isSecure()) {
            return;
        }

        $value = "max-age={$maxAge}; includeSubDomains";

        if (config('ops.security_headers.hsts_preload')) {
            $value .= '; preload';
        }

        $this->setDefault($response, 'Strict-Transport-Security', $value);
    }

    /** İçerik Güvenliği Politikası: panel ve herkese açık site için ayrı kip ve metin. */
    private function applyContentSecurityPolicy(Request $request, Response $response): void
    {
        if (! $this->isHtml($response) || $response->headers->has('Content-Security-Policy')) {
            return;
        }

        $isPanel = PanelPath::matches($request);
        $mode = (string) config($isPanel ? 'ops.security_headers.csp_panel' : 'ops.security_headers.csp_public');

        $header = match ($mode) {
            'enforce' => 'Content-Security-Policy',
            'report-only' => 'Content-Security-Policy-Report-Only',
            default => null,
        };

        if ($header === null) {
            return;
        }

        // Yönlendirme yanıtlarının gövdesi yoktur; nonce yalnız çizilen sayfalar içindir.
        $nonce = $isPanel || $response->isRedirection() ? null : CspNonce::for($request);

        $response->headers->set($header, match (true) {
            $isPanel => ContentSecurityPolicy::forPanel(),
            // Katalogun genişlik önizlemesi (yalnız yerel ortamda kayıtlı rota) aynı kökenden çerçeve gömer; başka hiçbir sayfa gömmez.
            default => ContentSecurityPolicy::forPublic($nonce, $nonce !== null && CspNonce::allowsEval($request), $request->routeIs('design-system.preview')),
        });

        if ($nonce !== null) {
            $this->stampInlineBlocks($response, $nonce);
        }
    }

    /**
     * Nonce'lu sayfalarda satır içi `<script>` ve `<style>` bloklarına nonce yazar. Dış kaynaklı (`src`) betikler
     * `'self'` ile zaten izinlidir, nonce taşıyan bloklar olduğu gibi kalır; veri blokları (`type="application/json"`)
     * yürütülmediği için nonce'dan zarar görmez.
     */
    private function stampInlineBlocks(Response $response, string $nonce): void
    {
        $html = $response->getContent();

        if (! is_string($html) || $html === '') {
            return;
        }

        $stamped = preg_replace_callback('/<(script|style)(?=[\s>])([^>]*)>/i', function (array $match) use ($nonce): string {
            if (stripos($match[2], 'nonce=') !== false || (strtolower($match[1]) === 'script' && stripos($match[2], ' src=') !== false)) {
                return $match[0];
            }

            return '<'.$match[1].' nonce="'.$nonce.'"'.$match[2].'>';
        }, $html);

        if (is_string($stamped)) {
            $response->setContent($stamped);
        }
    }

    /** Yanıt bir HTML belgesi mi? (JSON/dosya yanıtlarına CSP gerekmez.) */
    private function isHtml(Response $response): bool
    {
        return str_starts_with(strtolower((string) $response->headers->get('Content-Type', 'text/html')), 'text/html');
    }
}
