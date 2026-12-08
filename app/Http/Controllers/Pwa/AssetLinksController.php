<?php

namespace App\Http\Controllers\Pwa;

use App\Http\Controllers\Controller;
use App\Settings\PwaSettings;
use Illuminate\Http\JsonResponse;

/**
 * Android TWA için Digital Asset Links: yalnızca panelde tanımlı paket adı ve parmak izlerini yansıtır.
 * Henüz tanımlı değilse doğrulama araçlarının JSON beklemesi nedeniyle boş bir dizi döner (HTML 404 değil).
 */
class AssetLinksController extends Controller
{
    public function __invoke(PwaSettings $settings): JsonResponse
    {
        $fingerprints = array_values(array_filter($settings->twa_sha256_fingerprints));

        if (blank($settings->twa_package_name) || $fingerprints === []) {
            return response()->json([], 200, ['Cache-Control' => 'public, max-age=300']);
        }

        return response()->json([[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => $settings->twa_package_name,
                'sha256_cert_fingerprints' => $fingerprints,
            ],
        ]], 200, [
            'Cache-Control' => 'public, max-age=3600',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
