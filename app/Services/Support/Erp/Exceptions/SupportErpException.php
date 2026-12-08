<?php

namespace App\Services\Support\Erp\Exceptions;

use App\Services\Support\Erp\Http\EnforceErpRequest;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * ERP destek ucunun hata cevabı: `{"error": {"code", "message"}}` + `X-Request-Id`.
 * Ayrıntı, yol, anahtar ya da başka bir lisansa ait bilgi içermez; bilinmeyen anahtar ile yetkisiz lisans aynı cevabı alır.
 */
class SupportErpException extends RuntimeException implements ShouldntReport
{
    /**
     * @param  array<string, string>  $headers
     * @param  list<string>  $fields  Doğrulaması başarısız alan adları (değer içermez).
     */
    final public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        public readonly array $headers = [],
        public readonly array $fields = [],
    ) {
        parent::__construct($errorCode);
    }

    public static function httpsRequired(): static
    {
        return new static(400, 'https_required');
    }

    public static function malformedJson(): static
    {
        return new static(400, 'malformed_json');
    }

    public static function payloadTooLarge(): static
    {
        return new static(413, 'payload_too_large');
    }

    public static function unsupportedMediaType(): static
    {
        return new static(415, 'unsupported_media_type');
    }

    /** @param list<string> $fields */
    public static function validationFailed(array $fields = []): static
    {
        return new static(422, 'validation_failed', [], $fields);
    }

    /** Bilinmeyen anahtar, askıdaki/süresi dolmuş lisans ve bağsız alan adı aynı cevabı verir (anahtar sızıntı oracle'ı yok). */
    public static function notEntitled(): static
    {
        return new static(403, 'license_not_entitled');
    }

    public static function senderBlocked(): static
    {
        return new static(403, 'request_rejected');
    }

    /** Destek henüz kurulmamış (etkin kuyruk yok): ERP istemcisi daha sonra yeniden dener. */
    public static function unavailable(): static
    {
        return new static(503, 'unavailable', ['Retry-After' => '300']);
    }

    public static function ticketNotFound(): static
    {
        return new static(404, 'ticket_not_found');
    }

    public static function rateLimited(int $retryAfter): static
    {
        return new static(429, 'rate_limited', ['Retry-After' => (string) max(1, $retryAfter)]);
    }

    public function render(Request $request): JsonResponse
    {
        $body = ['error' => ['code' => $this->errorCode, 'message' => __('support_inbound.erp_errors.'.$this->errorCode)]];

        if ($this->fields !== []) {
            $body['error']['fields'] = $this->fields;
        }

        $requestId = $request->attributes->get(EnforceErpRequest::REQUEST_ID_ATTRIBUTE);

        return response()->json($body, $this->status, [
            ...$this->headers,
            ...(is_string($requestId) ? ['X-Request-Id' => $requestId] : []),
        ]);
    }
}
