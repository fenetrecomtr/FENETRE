<?php

namespace App\Services\Monitoring\Probe;

/**
 * Genel internetten erişilemeyen (özel, geri döngü, bağlantı yerel, ayrılmış, çok noktalı yayın...) IP aralıkları.
 *
 * IPv4'e gömülü IPv6 biçimleri (IPv4-mapped `::ffff:a.b.c.d`, NAT64 `64:ff9b::/96`) önce gömülü IPv4 adrese
 * indirgenir; böylece bir özel adres IPv6 kılığıyla filtreyi aşamaz. Eski IPv4-uyumlu `::a.b.c.d` biçimi
 * (`::/96`, belirtilmemiş ve geri döngü adresleri dahil) tümüyle engellenir.
 */
final class IpRanges
{
    /** @var list<string> */
    private const BLOCKED_V4 = [
        '0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12',
        '192.0.0.0/24', '192.0.2.0/24', '192.88.99.0/24', '192.168.0.0/16', '198.18.0.0/15',
        '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4',
    ];

    /** @var list<string> */
    private const BLOCKED_V6 = [
        '::/96', '64:ff9b:1::/48', '100::/64', '2001::/23', '2001:db8::/32', '2002::/16',
        '3fff::/20', 'fc00::/7', 'fe80::/10', 'fec0::/10', 'ff00::/8',
    ];

    /** IP adresi geçerli ve genel internetten erişilebilir mi? */
    public static function isPublic(string $ip): bool
    {
        $binary = @inet_pton($ip);

        if ($binary === false) {
            return false;
        }

        $binary = self::embeddedIpv4($binary) ?? $binary;
        $blocked = strlen($binary) === 4 ? self::BLOCKED_V4 : self::BLOCKED_V6;

        foreach ($blocked as $cidr) {
            if (self::contains($cidr, $binary)) {
                return false;
            }
        }

        return true;
    }

    /** IPv4-mapped ve NAT64 adreslerdeki gömülü IPv4 (4 bayt); başka biçimde null. */
    private static function embeddedIpv4(string $binary): ?string
    {
        if (strlen($binary) !== 16) {
            return null;
        }

        $mappedPrefix = str_repeat("\0", 10)."\xff\xff";
        $nat64Prefix = "\x00\x64\xff\x9b".str_repeat("\0", 8);

        if (str_starts_with($binary, $mappedPrefix) || str_starts_with($binary, $nat64Prefix)) {
            return substr($binary, 12, 4);
        }

        return null;
    }

    /** İkili adres CIDR aralığında mı? (Adres ve aralık aynı uzunlukta değilse hayır.) */
    private static function contains(string $cidr, string $binary): bool
    {
        [$network, $bits] = explode('/', $cidr);
        $networkBinary = inet_pton($network);

        if ($networkBinary === false || strlen($networkBinary) !== strlen($binary)) {
            return false;
        }

        $bits = (int) $bits;
        $fullBytes = intdiv($bits, 8);

        if (substr($binary, 0, $fullBytes) !== substr($networkBinary, 0, $fullBytes)) {
            return false;
        }

        $remaining = $bits % 8;

        if ($remaining === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remaining)) & 0xFF;

        return (ord($binary[$fullBytes]) & $mask) === (ord($networkBinary[$fullBytes]) & $mask);
    }
}
