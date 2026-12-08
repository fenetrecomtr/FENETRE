<?php

use App\Services\Webhooks\UnsafeWebhookUrl;
use App\Services\Webhooks\WebhookUrlGuard;

require_once __DIR__.'/WebhookTestHelpers.php';

function guardWith(array $ips = ['93.184.216.34']): WebhookUrlGuard
{
    return new WebhookUrlGuard(fn (string $host): array => $ips);
}

it('accepts a public https address and pins the connection to the resolved IP', function (): void {
    $target = guardWith(['93.184.216.34'])->resolve('https://hooks.example.test/in');

    expect($target->ip)->toBe('93.184.216.34')->and($target->port)->toBe(443)
        ->and($target->curlResolveEntry())->toBe('hooks.example.test:443:93.184.216.34');
});

it('rejects unsafe addresses', function (string $url, string $reason): void {
    try {
        guardWith()->resolve($url);
        $actual = 'accepted';
    } catch (UnsafeWebhookUrl $exception) {
        $actual = $exception->reason;
    }

    expect($actual)->toBe($reason);
})->with([
    'plain http' => ['http://hooks.example.test/in', 'scheme'],
    'ftp' => ['ftp://hooks.example.test/in', 'scheme'],
    'credentials' => ['https://user:pass@hooks.example.test/in', 'userinfo'],
    'odd port' => ['https://hooks.example.test:6379/in', 'port'],
    'loopback v4' => ['https://127.0.0.1/in', 'private_address'],
    'private 10.x' => ['https://10.1.2.3/in', 'private_address'],
    'private 172.16' => ['https://172.16.0.5/in', 'private_address'],
    'private 192.168' => ['https://192.168.1.10/in', 'private_address'],
    'cloud metadata' => ['https://169.254.169.254/latest/meta-data', 'private_address'],
    'carrier grade nat' => ['https://100.64.0.1/in', 'private_address'],
    'ipv6 loopback' => ['https://[::1]/in', 'private_address'],
    'ipv6 unique local' => ['https://[fd00::1]/in', 'private_address'],
    'ipv6 link local' => ['https://[fe80::1]/in', 'private_address'],
    'ipv4 mapped loopback' => ['https://[::ffff:127.0.0.1]/in', 'private_address'],
    'malformed' => ['not a url', 'malformed'],
]);

it('rejects a host that resolves to a private address (DNS rebinding)', function (array $ips): void {
    expect(fn () => guardWith($ips)->resolve('https://rebind.example.test/in'))->toThrow(UnsafeWebhookUrl::class);
})->with([
    'single private' => [['10.0.0.8']],
    'public first, private second' => [['93.184.216.34', '127.0.0.1']],
    'metadata' => [['169.254.169.254']],
]);

it('rejects localhost and unresolvable names', function (): void {
    expect(fn () => guardWith(['127.0.0.1'])->resolve('https://localhost/in'))->toThrow(UnsafeWebhookUrl::class)
        ->and(fn () => guardWith([])->resolve('https://nowhere.example.test/in'))->toThrow(UnsafeWebhookUrl::class);
});

it('allows http and private targets only when explicitly allowed outside production', function (): void {
    config(['api.webhooks.allow_insecure_targets' => true]);

    expect(guardWith(['127.0.0.1'])->resolve('http://localhost:8080/in')->ip)->toBe('127.0.0.1');

    // Üretim ortamında bayrak tek başına gevşetme sağlamaz.
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => guardWith(['127.0.0.1'])->resolve('http://localhost:8080/in'))->toThrow(UnsafeWebhookUrl::class);
});

it('rejects IPv4-compatible IPv6 addresses', function (): void {
    expect(fn () => guardWith()->resolve('https://[::7f00:1]/in'))->toThrow(UnsafeWebhookUrl::class)
        ->and(fn () => guardWith()->resolve('https://[::10.0.0.1]/in'))->toThrow(UnsafeWebhookUrl::class);
});

it('prefers an IPv4 address when a host resolves to both families', function (): void {
    $target = guardWith(['2606:2800:220:1:248:1893:25c8:1946', '93.184.216.34'])->resolve('https://dual.example.test/in');

    expect($target->ip)->toBe('93.184.216.34');
});

it('keeps the IPv6 address when the host has no IPv4 record', function (): void {
    $target = guardWith(['2606:2800:220:1:248:1893:25c8:1946'])->resolve('https://v6.example.test/in');

    expect($target->ip)->toBe('2606:2800:220:1:248:1893:25c8:1946');
});
