<?php

namespace App\Services\Monitoring\Probe;

use Illuminate\Container\Attributes\Bind;

/** Ana makine adını IP adreslerine çözer. Testlerde sahtelenebilmesi için arayüzdür. */
#[Bind(DnsHostResolver::class)]
interface HostResolver
{
    /** @return list<string> Çözülen IPv4/IPv6 adresleri; çözülemezse boş liste. */
    public function resolve(string $host): array;
}
