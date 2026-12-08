<?php

namespace App\Support\Ops;

use App\Support\Panel\PanelPath;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Vite;

/**
 * Önbelleğe alınmayan herkese açık sayfalar için istek başına İçerik Güvenliği Politikası nonce'u.
 *
 * Genel site rotaları (`site.*`: önbellekli sayfalar, arama sonuçları, akışlar) nonce taşıyamaz: HTML herkese aynı
 * sunulur ve doğrulayıcıyla (ETag/304) önbelleklenir, satır içi stil blokları özetle (hash) izinlenir. Destek portalı, çevrimdışı sayfa, kilit açma ve tercih sayfaları gibi diğer genel sayfalar
 * nonce kullanır; yönetim paneli politikası nonce içermez (`'unsafe-inline'` ile birlikte nonce onu etkisizleştirirdi).
 * Nonce rota eşleştiği anda üretilir ki görünüm çizilirken `@vite` ve Livewire aynı değeri kullanabilsin.
 */
final class CspNonce
{
    /** Nonce'un istek özniteliği olarak saklandığı ad. */
    public const ATTRIBUTE = 'csp.nonce';

    /** Eşleşen rota için gerekiyorsa nonce üretir ve `Vite`'a bildirir; var olanı yeniden üretmez. */
    public static function begin(Request $request, Route $route): void
    {
        if ($request->attributes->has(self::ATTRIBUTE) || ! self::applies($request, $route)) {
            return;
        }

        $nonce = bin2hex(random_bytes(16));

        $request->attributes->set(self::ATTRIBUTE, $nonce);
        Vite::useCspNonce($nonce);
    }

    /** Bu istek için üretilmiş nonce; yoksa null. */
    public static function for(Request $request): ?string
    {
        $nonce = $request->attributes->get(self::ATTRIBUTE);

        return is_string($nonce) && $nonce !== '' ? $nonce : null;
    }

    /** Livewire çalıştıran herkese açık sayfa mı (betik değerlendirme izni gerekir)? */
    public static function allowsEval(Request $request): bool
    {
        return $request->routeIs(...(array) config('security.csp.eval_routes', []));
    }

    /** Nonce'lu politika bu rota için geçerli mi: panel ve genel site rotaları dışındaki herkese açık HTML sayfaları. */
    private static function applies(Request $request, Route $route): bool
    {
        return ! PanelPath::matches($request)
            && ! str_starts_with((string) $route->getName(), 'site.')
            && in_array((string) config('ops.security_headers.csp_public'), ['enforce', 'report-only'], true);
    }
}
