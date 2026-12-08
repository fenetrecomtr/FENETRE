<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Her isteğe izlenebilir bir `request_id` verir.
 *
 * Ters vekilin (Nginx/CDN) gönderdiği `X-Request-Id` güvenli biçimdeyse korunur, aksi halde yeni bir ULID üretilir.
 * Kimlik, Laravel günlük bağlamına (`Context`) yazılır: o istekteki her günlük satırına ve istekten kuyruğa
 * atılan işlere otomatik eklenir. Aynı kimlik yanıt başlığında döner; kullanıcı destek talebinde paylaşabilir.
 * Yanıtta kimlik başlığı zaten varsa korunur.
 */
class RequestId
{
    /** İstek ve yanıt başlığı adı. */
    public const HEADER = 'X-Request-Id';

    /** Günlük bağlamındaki anahtar. */
    public const CONTEXT_KEY = 'request_id';

    /** Dışarıdan gelen kimlik yalnızca bu kalıba uyuyorsa kabul edilir (günlük enjeksiyonunu önler). */
    private const ACCEPTED_FORMAT = '/^[A-Za-z0-9._-]{8,64}$/';

    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $this->resolve($request);

        $request->headers->set(self::HEADER, $requestId);
        Context::add(self::CONTEXT_KEY, $requestId);

        $response = $next($request);

        // Yanıtta kimlik zaten varsa (örn. imzalı lisans cevabı kendi kimliğini taşır) o geçerlidir, ezilmez.
        if (! $response->headers->has(self::HEADER)) {
            $response->headers->set(self::HEADER, $requestId);
        }

        return $response;
    }

    /** Gelen başlıktaki güvenli kimliği döndürür; yoksa yeni üretir. */
    private function resolve(Request $request): string
    {
        $incoming = (string) $request->headers->get(self::HEADER, '');

        return preg_match(self::ACCEPTED_FORMAT, $incoming) === 1 ? $incoming : (string) Str::ulid();
    }
}
