<?php

namespace App\Services\Api;

use Illuminate\Http\JsonResponse;

/**
 * RFC 9457 (`application/problem+json`) hata yanıtları: tüm API hataları tek biçimdedir.
 * `type` kararlı, makine okunur bir kod; `detail` kullanıcı diline çevrilmiş açıklamadır.
 */
final class Problem
{
    public const CONTENT_TYPE = 'application/problem+json';

    /**
     * @param  array<string, mixed>  $extra  Ek alanlar (ör. `errors`, `retry_after`).
     * @param  array<string, string>  $headers
     */
    public static function response(int $status, string $code, ?string $detail = null, array $extra = [], array $headers = []): JsonResponse
    {
        $body = [
            'type' => 'urn:problem:'.$code,
            'title' => __('api.problems.'.$code.'.title'),
            'status' => $status,
            'code' => $code,
            'detail' => $detail ?? __('api.problems.'.$code.'.detail'),
            ...$extra,
        ];

        $requestId = request()->headers->get('X-Request-Id');

        if (is_string($requestId)) {
            $body['request_id'] = $requestId;
        }

        return new JsonResponse($body, $status, [...$headers, 'Content-Type' => self::CONTENT_TYPE]);
    }
}
