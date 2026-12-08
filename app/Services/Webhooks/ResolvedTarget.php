<?php

namespace App\Services\Webhooks;

/** Doğrulanmış webhook hedefi: bağlantı, çözülen IP'ye sabitlenir (DNS rebinding koruması). */
final readonly class ResolvedTarget
{
    public function __construct(
        public string $url,
        public string $host,
        public int $port,
        public string $ip,
    ) {}

    /** cURL `CURLOPT_RESOLVE` girdisi: `host:port:ip`. */
    public function curlResolveEntry(): string
    {
        return $this->host.':'.$this->port.':'.$this->ip;
    }
}
