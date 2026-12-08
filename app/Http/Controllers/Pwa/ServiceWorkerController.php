<?php

namespace App\Http\Controllers\Pwa;

use App\Http\Controllers\Controller;
use App\Settings\PwaSettings;
use App\Support\Pwa\BuildFingerprint;
use App\Support\Pwa\PwaSurface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Service worker betiğini sunar: başa sürüm kimliği ve yapılandırma eklenir, gövde resources/pwa/sw.js'tir.
 * Yüzey kapalıysa eski kurulumları temizleyen "kendini kaldıran" betik döner.
 */
class ServiceWorkerController extends Controller
{
    public function __invoke(Request $request, PwaSettings $settings, BuildFingerprint $fingerprint): Response
    {
        $surface = PwaSurface::from($request->route('surface'));

        $script = $surface->isEnabled($settings)
            ? $this->activeScript($surface, $fingerprint)
            : (string) file_get_contents(resource_path('pwa/sw-kill.js'));

        $response = new Response($script, 200, [
            'Content-Type' => 'text/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache, max-age=0',
            'Service-Worker-Allowed' => $surface->scope(),
            'X-Content-Type-Options' => 'nosniff',
        ]);

        $response->setEtag(md5($script));
        $response->isNotModified($request);

        return $response;
    }

    private function activeScript(PwaSurface $surface, BuildFingerprint $fingerprint): string
    {
        $buildId = $fingerprint->buildId();
        $version = $fingerprint->iconVersion();

        $config = [
            'surface' => $surface->value,
            'scope' => $surface->scope(),
            'cachePrefix' => config('pwa.cache_prefix'),
            'offlineUrl' => route('pwa.offline', [], false),
            // Zorunlu çevrimdışı sayfa ayrıdır (offlineUrl); burada yalnızca isteğe bağlı ikonlar vardır.
            'precache' => [
                ...array_map(fn (string $name): string => route('pwa.icon', ['version' => $version, 'name' => $name], false), ['icon-192.png', 'icon-512.png', 'favicon-32.png']),
            ],
            'staticPrefixes' => config('pwa.static_prefixes'),
            'bypassPrefixes' => array_values(array_unique([PwaSurface::panelPath(), ...config('pwa.bypass_prefixes')])),
            'maxStaticEntries' => config('pwa.max_static_entries'),
            'cachePublicHtml' => false,
        ];

        // Panel yolu, yönetim yüzeyinin kendi kapsamıdır: orada gezinme kuralı işler, bypass listesinden çıkarılır.
        if ($surface === PwaSurface::Admin) {
            $config['bypassPrefixes'] = array_values(array_diff($config['bypassPrefixes'], [PwaSurface::panelPath()]));
        }

        return "const PWA_BUILD = '{$buildId}';\n"
            .'const PWA_CONFIG = '.json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).";\n\n"
            .file_get_contents(resource_path('pwa/sw.js'));
    }
}
