<?php

namespace App\Services\Licensing\Exceptions;

use App\Enums\Licensing\CheckOutcome;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Lisans API'sinin imzasız hata cevabı (biçim, oran ve altyapı sorunları). İş sonuçları (geçersiz anahtar,
 * süresi dolmuş lisans vb.) hata DEĞİLDİR; onlar HTTP 200 ile imzalı cevap olarak döner.
 *
 * Gövde `{"error": {"code", "message"}}` biçimindedir; istisna ayrıntısı, yol veya anahtar içermez.
 */
class LicenseApiException extends RuntimeException implements ShouldntReport
{
    /** Hata sonucunun istek niteliğindeki adı (ara katman günlüğe yazarken okur). */
    public const OUTCOME_ATTRIBUTE = 'license.error_outcome';

    /** @param  array<string, string>  $headers */
    final public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        public readonly CheckOutcome $outcome,
        public readonly array $headers = [],
    ) {
        parent::__construct($errorCode);
    }

    public static function malformedJson(): static
    {
        return new static(400, 'malformed_json', CheckOutcome::ValidationFailed);
    }

    public static function payloadTooLarge(): static
    {
        return new static(413, 'payload_too_large', CheckOutcome::ValidationFailed);
    }

    public static function unsupportedMediaType(): static
    {
        return new static(415, 'unsupported_media_type', CheckOutcome::ValidationFailed);
    }

    public static function validationFailed(): static
    {
        return new static(422, 'validation_failed', CheckOutcome::ValidationFailed);
    }

    public static function methodNotAllowed(string $allow): static
    {
        return new static(405, 'method_not_allowed', CheckOutcome::Error, ['Allow' => $allow]);
    }

    public static function notFound(): static
    {
        return new static(404, 'not_found', CheckOutcome::Error);
    }

    public static function rateLimited(int $retryAfter): static
    {
        return new static(429, 'rate_limited', CheckOutcome::RateLimited, ['Retry-After' => (string) max(1, $retryAfter)]);
    }

    public static function signingUnavailable(): static
    {
        return new static(503, 'signing_unavailable', CheckOutcome::SigningUnavailable, ['Retry-After' => '60']);
    }

    public static function serverError(): static
    {
        return new static(500, 'server_error', CheckOutcome::Error);
    }

    /** İstisna kendini JSON cevabına çevirir; sonuç, istek günlüğü için istek niteliğine de yazılır. */
    public function render(Request $request): JsonResponse
    {
        $request->attributes->set(self::OUTCOME_ATTRIBUTE, $this->outcome);

        return $this->toResponse();
    }

    public function toResponse(): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => $this->errorCode,
                'message' => __('license.errors.'.$this->errorCode),
            ],
        ], $this->status, $this->headers);
    }
}
