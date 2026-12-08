<?php

namespace App\Services\Monitoring\Probe;

/** Bir denetimin doğrulanmış hedefi: ne adrese, hangi yöntemle, neyi bekleyerek. */
final readonly class ProbeTarget
{
    public function __construct(
        public string $url,
        public string $scheme,
        public string $host,
        public ExpectedStatus $expectedStatus,
        public ?string $keyword = null,
        public string $method = 'GET',
        public int $timeoutSeconds = 10,
    ) {}

    /** Bağlantı noktası: şemanın varsayılanı (özel port desteklenmez). */
    public function port(): int
    {
        return $this->scheme === 'https' ? 443 : 80;
    }

    /** Anahtar sözcük gövdeyi gerektirir; bu durumda `HEAD` kullanılamaz. */
    public function requestMethod(): string
    {
        return $this->keyword !== null ? 'GET' : $this->method;
    }
}
