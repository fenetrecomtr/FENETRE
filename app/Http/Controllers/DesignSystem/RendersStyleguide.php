<?php

namespace App\Http\Controllers\DesignSystem;

use App\Support\DesignSystem\TokenCatalog;
use App\Support\Lang\Locales;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Katalog sayfalarının ortak yanıtı: dil `?lang=` ile seçilir (rehber oturumsuzdur, dil adreste taşınır) ve menü bağlantılarında
 * korunur; yanıtlar dizinlenmez ve önbelleğe alınmaz.
 */
trait RendersStyleguide
{
    /**
     * Seçilen dili uygular; menü bağlantılarına eklenecek sorguyu döndürür.
     *
     * @return array<string, string>
     */
    private function applyLanguage(Request $request): array
    {
        // Sorgu dizi de taşıyabilir (`?lang[]=x`): yalnız desteklenen bir dil kodu kabul edilir.
        $requested = $request->query(StyleguideController::LOCALE_QUERY);

        if (! is_string($requested) || ! in_array($requested, Locales::codes(), true)) {
            return [];
        }

        app()->setLocale($requested);

        return [StyleguideController::LOCALE_QUERY => $requested];
    }

    /**
     * Katalog sayfalarının tamamında bulunan görünüm verisi.
     *
     * @param  array<string, string>  $langQuery
     * @return array<string, mixed>
     */
    private function shared(?string $page, array $langQuery): array
    {
        return ['page' => $page, 'pages' => StyleguideController::PAGES, 'langQuery' => $langQuery, 'tokens' => app(TokenCatalog::class)];
    }

    /** @param  array<string, mixed>  $data */
    private function respond(string $view, array $data): Response
    {
        return response()->view($view, $data)->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'no-store, private');
    }
}
