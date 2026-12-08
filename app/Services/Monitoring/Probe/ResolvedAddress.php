<?php

namespace App\Services\Monitoring\Probe;

/** Ana makine adının doğrulanmış, kamuya açık IP adresi (bağlantı bu adrese sabitlenir). */
final readonly class ResolvedAddress
{
    public function __construct(public string $host, public string $ip) {}
}
