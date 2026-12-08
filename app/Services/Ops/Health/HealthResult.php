<?php

namespace App\Services\Ops\Health;

/**
 * Tek bir denetimin çıktısı. `messageCode` çeviri anahtarıdır (`ops_panel.health.messages.<kod>`); ham hata metni,
 * dosya yolu ve sır buraya konmaz. `metrics` küçük, sayısal/metinsel ölçü nesnesidir.
 */
final readonly class HealthResult
{
    /** @param  array<string, scalar|null>  $metrics */
    public function __construct(
        public HealthStatus $status,
        public string $messageCode,
        public array $metrics = [],
    ) {}

    /** @param  array<string, scalar|null>  $metrics */
    public static function ok(string $messageCode = 'ok', array $metrics = []): self
    {
        return new self(HealthStatus::Ok, $messageCode, $metrics);
    }

    /** @param  array<string, scalar|null>  $metrics */
    public static function warning(string $messageCode, array $metrics = []): self
    {
        return new self(HealthStatus::Warning, $messageCode, $metrics);
    }

    /** @param  array<string, scalar|null>  $metrics */
    public static function critical(string $messageCode, array $metrics = []): self
    {
        return new self(HealthStatus::Critical, $messageCode, $metrics);
    }

    /** @param  array<string, scalar|null>  $metrics */
    public static function unknown(string $messageCode, array $metrics = []): self
    {
        return new self(HealthStatus::Unknown, $messageCode, $metrics);
    }
}
