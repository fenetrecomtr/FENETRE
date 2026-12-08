<?php

namespace App\Http\Controllers\Site;

use App\Enums\Cms\FormKey;
use App\Http\Controllers\Controller;
use App\Site\Forms\FormToken;
use Illuminate\Http\JsonResponse;

/**
 * Taze (tek kullanımlık) form belirteci üretir. Sayfa önbelleğindeki sabit belirteç tüm ziyaretçilerle
 * paylaşıldığından betik, form odaklanınca buradan kendi belirtecini alır. Yanıt asla önbelleğe alınmaz.
 */
final class FormTokenController extends Controller
{
    public function __invoke(FormToken $tokens, string $siteLocale, string $form): JsonResponse
    {
        return response()
            ->json(['token' => $tokens->issueFresh(FormKey::from($form), $siteLocale)])
            ->header('Cache-Control', 'no-store')
            ->header('X-Robots-Tag', 'noindex');
    }
}
