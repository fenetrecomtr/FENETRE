<?php

use App\Services\Monitoring\Probe\IpRanges;

it('rejects every non-public address range', function (string $ip): void {
    expect(IpRanges::isPublic($ip))->toBeFalse();
})->with([
    'loopback' => '127.0.0.1',
    'loopback high' => '127.255.255.254',
    'unspecified' => '0.0.0.0',
    'this network' => '0.1.2.3',
    'rfc1918 10/8' => '10.1.2.3',
    'rfc1918 172.16/12 low' => '172.16.0.1',
    'rfc1918 172.16/12 high' => '172.31.255.255',
    'rfc1918 192.168/16' => '192.168.1.1',
    'cloud metadata' => '169.254.169.254',
    'link local' => '169.254.0.1',
    'cgnat low' => '100.64.0.1',
    'cgnat high' => '100.127.255.254',
    'benchmarking' => '198.18.0.1',
    'documentation 1' => '192.0.2.10',
    'documentation 2' => '198.51.100.7',
    'documentation 3' => '203.0.113.9',
    'multicast' => '224.0.0.1',
    'reserved' => '240.0.0.1',
    'broadcast' => '255.255.255.255',
    'ipv6 loopback' => '::1',
    'ipv6 unspecified' => '::',
    'ipv6 unique local' => 'fc00::1',
    'ipv6 unique local fd' => 'fd12:3456:789a::1',
    'ipv6 link local' => 'fe80::1',
    'ipv6 multicast' => 'ff02::1',
    'ipv6 documentation' => '2001:db8::1',
    'ipv6 6to4' => '2002:c000:204::1',
    'ipv4 mapped loopback' => '::ffff:127.0.0.1',
    'ipv4 mapped private' => '::ffff:10.0.0.1',
    'ipv4 mapped metadata' => '::ffff:169.254.169.254',
    'nat64 private' => '64:ff9b::a00:1',
    'garbage' => 'not-an-ip',
]);

it('accepts public addresses', function (string $ip): void {
    expect(IpRanges::isPublic($ip))->toBeTrue();
})->with([
    'ipv4' => '93.184.216.34',
    'ipv4 just outside rfc1918' => '172.32.0.1',
    'ipv4 just outside cgnat' => '100.128.0.1',
    'ipv4 just before link local' => '169.253.255.255',
    'ipv6' => '2606:2800:220:1:248:1893:25c8:1946',
    'ipv4 mapped public' => '::ffff:93.184.216.34',
]);
