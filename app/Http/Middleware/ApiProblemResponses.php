<?php

namespace App\Http\Middleware;

use App\Services\Api\Problem;
use App\Services\Api\RequestLogMasker;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * API yanıtlarının en dış katmanı: rotada fırlayan her istisnanın yanıtını RFC 9457 hata gövdesine çevirir.
 *
 * Laravel yönlendirici hattı istisnayı kendisi yakalayıp (raporlayıp) bir yanıta çevirir ve özgün istisnayı yanıta iliştirir;
 * bu katman o yanıtı tanıyıp tek biçimli hata gövdesiyle değiştirir. Beklenmeyen (5xx) hatalarda ayrıntı istemciye SIZMAZ
 * (hata ayıklama kipinde bile): yalnız `request_id` döner, bağlam maskeli istek özetiyle günlüğe yazılır.
 */
class ApiProblemResponses
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $exception = $response->exception ?? null;

        if (! $exception instanceof Throwable) {
            return $response;
        }

        return match (true) {
            $exception instanceof ValidationException => Problem::response(422, 'validation_failed', extra: ['errors' => $exception->errors()]),
            $exception instanceof AuthenticationException => Problem::response(401, 'unauthenticated'),
            $exception instanceof AuthorizationException => Problem::response(403, 'forbidden'),
            $exception instanceof ModelNotFoundException => Problem::response(404, 'not_found'),
            $exception instanceof HttpExceptionInterface => $this->fromHttpException($exception),
            default => $this->serverError($request),
        };
    }

    private function fromHttpException(HttpExceptionInterface $exception): Response
    {
        $status = $exception->getStatusCode();
        $headers = array_map('strval', $exception->getHeaders());

        return match (true) {
            $status === 401 => Problem::response(401, 'unauthenticated', headers: $headers),
            $status === 403 => Problem::response(403, 'forbidden'),
            $status === 404 => Problem::response(404, 'not_found'),
            $status === 405 => Problem::response(405, 'method_not_allowed', headers: $headers),
            $status === 429 => Problem::response(429, 'rate_limited', headers: $headers),
            $status >= 500 => Problem::response($status, 'server_error'),
            default => Problem::response($status, 'bad_request'),
        };
    }

    private function serverError(Request $request): Response
    {
        logger()->error('api.unhandled_exception', [
            'method' => $request->method(),
            'path' => RequestLogMasker::path($request->getRequestUri()),
            'headers' => RequestLogMasker::headers($request->headers->all()),
            'query' => RequestLogMasker::payload($request->query()),
        ]);

        return Problem::response(500, 'server_error');
    }
}
