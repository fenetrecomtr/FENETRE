<?php

namespace App\Http\Controllers\Pwa;

use App\Http\Controllers\Controller;
use App\Settings\PwaSettings;
use App\Support\Pwa\ManifestBuilder;
use App\Support\Pwa\PwaSurface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Web uygulaması manifest'ini sunar (oturumsuz, çerezsiz, ETag'li). */
class ManifestController extends Controller
{
    public function __invoke(Request $request, ManifestBuilder $builder, PwaSettings $settings): Response
    {
        $surface = PwaSurface::from($request->route('surface'));

        abort_unless($surface->isEnabled($settings), 404);

        $response = new Response(
            (string) json_encode($builder->build($surface), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            200,
            [
                'Content-Type' => 'application/manifest+json',
                'Cache-Control' => 'public, max-age=300, stale-while-revalidate=3600',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );

        $response->setEtag(md5((string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
