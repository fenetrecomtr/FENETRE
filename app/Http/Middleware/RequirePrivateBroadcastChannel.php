<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Yayın yetkilendirme ucunda (`/broadcasting/auth`) yalnız `private-` kanallarının imzalanmasına izin verir.
 *
 * Panel yalnız özel kanal kullanır; `presence-` (üye listesi sızdırır) ve önek taşımayan kanal adları
 * çerçeve katmanında da geri çağrıya ulaşabildiğinden istek daha kanal çözülmeden reddedilir.
 */
class RequirePrivateBroadcastChannel
{
    /** Panelde kullanılan tek kanal öneki. */
    private const PREFIX = 'private-';

    public function handle(Request $request, Closure $next): Response
    {
        $channel = $request->input('channel_name');

        abort_unless(is_string($channel) && str_starts_with($channel, self::PREFIX), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
