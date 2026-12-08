<?php

namespace App\Services\Comms\Dns;

/** Sistem çözücüsüyle (`dns_get_record`) TXT sorgular. */
class SystemDnsResolver implements DnsResolver
{
    public function txt(string $host): array
    {
        $records = @dns_get_record($host, DNS_TXT);

        if ($records === false) {
            return [];
        }

        return array_map(
            fn (array $record): string => (string) ($record['txt'] ?? implode('', (array) ($record['entries'] ?? []))),
            $records,
        );
    }
}
