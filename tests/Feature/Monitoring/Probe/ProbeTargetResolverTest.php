<?php

use App\Enums\Monitoring\ProbeFailure;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Probe\ProbeException;
use App\Services\Monitoring\Probe\ProbeTargetResolver;
use App\Settings\MonitoringSettings;
use App\Support\Monitoring\Thresholds;

beforeEach(function (): void {
    $this->resolver = app(ProbeTargetResolver::class);
    $this->limits = new Thresholds(probeTimeoutSeconds: 7);
});

function monitorFor(string $domain, array $attributes = []): InstallationMonitor
{
    $monitor = InstallationMonitor::factory()->create($attributes);
    $monitor->installation->forceFill(['domain' => $domain])->saveQuietly();

    return $monitor->load('installation');
}

it('derives the target from the installation domain and the default path', function (): void {
    $target = $this->resolver->for(monitorFor('customer.example.org'), $this->limits);

    expect($target->url)->toBe('https://customer.example.org/up')
        ->and($target->scheme)->toBe('https')
        ->and($target->host)->toBe('customer.example.org')
        ->and($target->timeoutSeconds)->toBe(7)
        ->and($target->port())->toBe(443);
});

it('honours the configured default path and the per monitor overrides', function (): void {
    $settings = app(MonitoringSettings::class);
    $settings->default_probe_path = 'health/ping';
    $settings->save();

    $derived = app(ProbeTargetResolver::class)->for(monitorFor('customer.example.org'), $this->limits);
    $custom = app(ProbeTargetResolver::class)->for(monitorFor('other.example.org', [
        'probe_url' => 'https://other.example.org/status?full=1',
        'probe_method' => 'HEAD',
        'expected_status' => '200,204',
        'expected_keyword' => 'ready',
    ]), $this->limits);

    expect($derived->url)->toBe('https://customer.example.org/health/ping')
        ->and($custom->url)->toBe('https://other.example.org/status?full=1')
        ->and($custom->keyword)->toBe('ready')
        ->and($custom->requestMethod())->toBe('GET')
        ->and($custom->expectedStatus->matches(204))->toBeTrue()
        ->and($custom->expectedStatus->matches(205))->toBeFalse();
});

it('rejects invalid or unsafe probe targets', function (string $url): void {
    $monitor = monitorFor('customer.example.org', ['probe_url' => $url]);

    expect(fn () => $this->resolver->for($monitor, $this->limits))
        ->toThrow(fn (ProbeException $exception): bool => $exception->failure === ProbeFailure::BlockedTarget);
})->with([
    'plain http' => 'http://customer.example.org/up',
    'ftp' => 'ftp://customer.example.org/up',
    'credentials' => 'https://user:secret@customer.example.org/up',
    'custom port' => 'https://customer.example.org:8443/up',
    'invalid host' => 'https://exa mple.org/up',
    'no host' => 'https:///up',
    'not a url' => 'customer.example.org',
]);

it('allows plain http only when the setting is enabled', function (): void {
    $settings = app(MonitoringSettings::class);
    $settings->allow_http_probes = true;
    $settings->save();

    $target = app(ProbeTargetResolver::class)->for(monitorFor('customer.example.org', ['probe_url' => 'http://customer.example.org/up']), $this->limits);

    expect($target->scheme)->toBe('http')->and($target->port())->toBe(80);
});

it('has nothing to probe without a domain', function (): void {
    $monitor = monitorFor('customer.example.org');
    $monitor->installation->forceFill(['domain' => null])->saveQuietly();

    expect(fn () => $this->resolver->for($monitor->fresh('installation'), $this->limits))->toThrow(ProbeException::class);
});
