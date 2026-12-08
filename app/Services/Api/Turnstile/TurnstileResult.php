<?php

namespace App\Services\Api\Turnstile;

/** Turnstile doğrulama sonucu. `unreachable`: Cloudflare'e ulaşılamadı (başarısızlıkta davranış çağıranın hata kipine bağlıdır). */
final readonly class TurnstileResult
{
    /**
     * @param  list<string>  $errorCodes  Cloudflare hata kodları (ör. `invalid-input-response`).
     */
    private function __construct(
        public bool $passed,
        public string $reason,
        public bool $unreachable = false,
        public array $errorCodes = [],
    ) {}

    public static function passed(): self
    {
        return new self(true, 'passed');
    }

    /** @param  list<string>  $errorCodes */
    public static function failed(string $reason, array $errorCodes = []): self
    {
        return new self(false, $reason, false, $errorCodes);
    }

    public static function unreachable(): self
    {
        return new self(false, 'unreachable', true);
    }
}
