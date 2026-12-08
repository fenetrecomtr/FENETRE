<?php

use App\Enums\Monitoring\ProbeFailure;
use App\Services\Monitoring\Probe\HostResolver;
use App\Services\Monitoring\Probe\ProbeException;
use App\Services\Monitoring\Probe\SsrfGuard;
use Tests\Feature\Monitoring\Engine\EngineFixtures;

require_once __DIR__.'/../../../Feature/Monitoring/Engine/EngineFixtures.php';

beforeEach(function (): void {
    config(['monitoring.allow_private_targets' => false]);
});

it('rejects hosts that resolve to non-public addresses', function (string $host, array $records): void {
    EngineFixtures::fakeDns([$host => $records]);

    expect(fn () => app(SsrfGuard::class)->assertPublicAddress($host))
        ->toThrow(fn (ProbeException $exception): bool => $exception->failure === ProbeFailure::BlockedTarget);
})->with([
    'loopback' => ['loop.example.org', ['127.0.0.1']],
    'ipv6 loopback' => ['loop6.example.org', ['::1']],
    'private 10' => ['ten.example.org', ['10.0.0.8']],
    'private 172' => ['mid.example.org', ['172.20.1.1']],
    'private 192' => ['lan.example.org', ['192.168.0.10']],
    'metadata' => ['meta.example.org', ['169.254.169.254']],
    'cgnat' => ['cgn.example.org', ['100.64.1.1']],
    'unspecified' => ['any.example.org', ['0.0.0.0']],
    'unique local v6' => ['ula.example.org', ['fd00::5']],
    'ipv4 mapped v6' => ['mapped.example.org', ['::ffff:192.168.1.1']],
    'rebinding mixed records' => ['mixed.example.org', ['93.184.216.34', '10.0.0.1']],
]);

it('rejects internal names without asking DNS', function (string $host): void {
    EngineFixtures::fakeDns();

    expect(fn () => app(SsrfGuard::class)->assertPublicAddress($host))
        ->toThrow(fn (ProbeException $exception): bool => $exception->failure === ProbeFailure::BlockedTarget);
})->with(['localhost', 'app.localhost', 'printer.local', 'db.internal', 'LOCALHOST.', 'router.home.arpa']);

it('rejects ip literals in non-public ranges', function (string $literal): void {
    expect(fn () => app(SsrfGuard::class)->assertPublicAddress($literal))
        ->toThrow(fn (ProbeException $exception): bool => $exception->failure === ProbeFailure::BlockedTarget);
})->with(['127.0.0.1', '10.1.1.1', '169.254.169.254', '::1']);

it('reports unresolvable hosts as dns failures', function (): void {
    app()->instance(HostResolver::class, new class implements HostResolver
    {
        public function resolve(string $host): array
        {
            return [];
        }
    });

    expect(fn () => app(SsrfGuard::class)->assertPublicAddress('nowhere.example.org'))
        ->toThrow(fn (ProbeException $exception): bool => $exception->failure === ProbeFailure::Dns);
});

it('returns the first public ipv4 address and pins it', function (): void {
    EngineFixtures::fakeDns(['dual.example.org' => ['2606:2800:220:1::1', '93.184.216.34']]);

    $address = app(SsrfGuard::class)->assertPublicAddress('Dual.Example.org.');

    expect($address->host)->toBe('dual.example.org')->and($address->ip)->toBe('93.184.216.34');
});

it('allows private targets only outside production and only when configured', function (): void {
    EngineFixtures::fakeDns(['dev.example.org' => ['127.0.0.1']]);
    $guard = app(SsrfGuard::class);

    expect($guard->allowPrivate())->toBeFalse();

    config(['monitoring.allow_private_targets' => true]);

    expect($guard->allowPrivate())->toBeTrue()
        ->and($guard->assertPublicAddress('dev.example.org')->ip)->toBe('127.0.0.1');

    app()->detectEnvironment(fn (): string => 'production');

    expect($guard->allowPrivate())->toBeFalse()
        ->and(fn () => $guard->assertPublicAddress('dev.example.org'))->toThrow(ProbeException::class);

    app()->detectEnvironment(fn (): string => 'testing');
});
