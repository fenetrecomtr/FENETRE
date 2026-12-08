<?php

namespace App\Http\Responses;

use Illuminate\Http\Response;

/**
 * Genel (panel dışı) arayüzü olmayan adreslerin tek, nötr yanıtı: tek satır düz metin, stil ve işaretleme yok,
 * dizinlenmez ve önbelleğe alınmaz. Rotalarda tek eylemli denetleyici olarak kullanılır (`Route::get($yol, PlaceholderResponse::class)`);
 * denetleyiciler iş mantığını bitirdikten sonra `make()` ile aynı yanıtı döndürür.
 */
final class PlaceholderResponse
{
    /** Yanıt gövdesi (tek satır). */
    public const BODY = 'Bu sayfa şu anda görüntülenemiyor.';

    public function __invoke(): Response
    {
        return self::make();
    }

    public static function make(int $status = 200): Response
    {
        return response(self::BODY, $status, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
