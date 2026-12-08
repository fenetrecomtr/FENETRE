<?php

namespace App\Services\Monitoring\Probe;

/** Sistem DNS çözümleyicisiyle A ve AAAA kayıtlarını okur. */
final class DnsHostResolver implements HostResolver
{
    /** Çözümleyici zaman aşımı yalnız ilk sorgudan önce uygulanır; süreç ömrü boyunca bir kez ayarlanır. */
    private static bool $configured = false;

    public function resolve(string $host): array
    {
        $this->limitResolverTime();

        $records = @dns_get_record($host, DNS_A | DNS_AAAA);

        if ($records === false) {
            return [];
        }

        $addresses = [];

        foreach ($records as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;

            if (is_string($address) && $address !== '') {
                $addresses[] = $address;
            }
        }

        return array_values(array_unique($addresses));
    }

    /**
     * `dns_get_record` kendi zaman aşımı sunmaz; sistem çözümleyicisinin `RES_OPTIONS` değişkeni sorgunun
     * sonsuza dek beklemesini önler (hedef: en kötü durumda deneme x zaman aşımı saniye).
     */
    private function limitResolverTime(): void
    {
        if (self::$configured || getenv('RES_OPTIONS') !== false) {
            return;
        }

        self::$configured = true;
        putenv(sprintf('RES_OPTIONS=timeout:%d attempts:%d', max(1, (int) config('monitoring.dns.timeout_seconds', 2)), max(1, (int) config('monitoring.dns.attempts', 2))));
    }
}
