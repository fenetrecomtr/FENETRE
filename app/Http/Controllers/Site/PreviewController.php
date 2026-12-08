<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Site\Preview\PreviewLinks;
use App\Site\Rendering\PageResponder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Taslak içerik önizlemesi (`/_preview/{tür}/{kimlik}/{dil}`). Üç koşul birlikte aranır: geçerli imza (`signed` ara
 * katmanı), panel oturumu ve içeriği düzenleme yetkisi. Yanıt asla indekslenmez ve önbelleğe alınmaz.
 * Oturumsuz ziyaretçi panel girişine yönlendirilir; yetkisiz oturum 403 alır.
 */
final class PreviewController extends Controller
{
    public function __invoke(Request $request, PreviewLinks $links, PageResponder $responder, string $type, string $publicId, string $locale): Response
    {
        abort_unless(array_key_exists($locale, config('locales.supported')), 404);

        if (! Auth::check()) {
            return redirect()->guest(route('filament.admin.auth.login'));
        }

        $content = $links->resolve($type, $publicId);

        abort_if($content === null, 404);
        abort_unless(Gate::allows('update', $content), 403);

        // Bu uç dil öneki taşımaz (`ResolveSiteLocale` çalışmaz): içerik dili adresteki parametredir.
        app()->setLocale($locale);
        Carbon::setLocale($locale);

        $response = $responder->preview($request, $content, $locale);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');

        return $response;
    }
}
