<?php

use App\Rules\PublicMailHost;
use App\Services\Comms\Transport\MailHostGuard;
use App\Services\Comms\Transport\UnsafeMailHost;
use App\Services\Monitoring\Probe\HostResolver;

/** Sahte çözümleyici: ad -> adres listesi (DNS'e çıkmaz). */
function fakeMailResolver(array $addresses): MailHostGuard
{
    return new MailHostGuard(new class($addresses) implements HostResolver
    {
        public function __construct(private readonly array $addresses) {}

        public function resolve(string $host): array
        {
            return $this->addresses;
        }
    });
}

/** Kuralı çalıştırır; reddedildiyse true döner. */
function mailHostRejected(string $host, array $resolved = ['93.184.216.34']): bool
{
    $failed = false;
    (new PublicMailHost(fakeMailResolver($resolved)))->validate('host', $host, function () use (&$failed): void {
        $failed = true;
    });

    return $failed;
}

it('rejects local names and obfuscated or private IP spellings', function (string $host) {
    expect(mailHostRejected($host))->toBeTrue();
})->with(['localhost', '127.0.0.1', '10.1.2.3', '127.1', '0177.0.0.1', '0x7f.0.0.1', '2130706433', 'printer.local']);

it('accepts public host names and public IPs', function (string $host) {
    expect(mailHostRejected($host))->toBeFalse();
})->with(['smtp.example.com', '8.8.4.4']);

it('rejects public-looking names that resolve to any non-public address', function (array $resolved) {
    expect(mailHostRejected('127.0.0.1.nip.io', $resolved))->toBeTrue();
})->with([[['127.0.0.1']], [['93.184.216.34', '10.0.0.5']], [['::1']]]);

it('refuses to connect when a mail host resolves to a private address', function (string $resolved) {
    expect(fn () => fakeMailResolver([$resolved])->assertPublic('mail.example.com'))->toThrow(UnsafeMailHost::class);
})->with(['10.0.0.5', '127.0.0.1', '169.254.169.254', '::1']);

it('lets a mail host with only public addresses through and ignores unresolvable names', function () {
    fakeMailResolver(['93.184.216.34'])->assertPublic('mail.example.com');
    fakeMailResolver([])->assertPublic('nowhere.example.com');
    config(['comms.settings.allow_private_hosts' => true]);
    fakeMailResolver(['10.0.0.5'])->assertPublic('lan.example.com');

    expect(true)->toBeTrue();
});
