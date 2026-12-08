<?php

use App\Models\User;
use App\Services\Ops\Health\HealthCheckKey;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Tests\Support\OpsMigrations;

it('answers /health with a bare status and leaks nothing', function () {
    $response = $this->getJson('/health');

    $response->assertOk()->assertExactJson(['status' => 'ok']);

    $headers = strtolower((string) $response->headers);
    $body = (string) $response->getContent();

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('X-Robots-Tag'))->toContain('noindex')
        ->and($response->headers->has('Set-Cookie'))->toBeFalse()
        ->and($body)->not->toContain((string) config('version.current'))
        ->and($body)->not->toContain(base_path())
        ->and($body)->not->toContain((string) config('database.connections.mysql.database'))
        ->and($body)->not->toContain('database')
        ->and($headers)->not->toContain('x-powered-by');
});

it('does not expose any check name, metric or error on the public endpoint, even when unhealthy', function () {
    Cache::shouldReceive('get')->andReturn(null);
    Cache::shouldReceive('put')->andThrow(new RuntimeException('cache down at /srv/secret'));

    $response = $this->getJson('/health');

    $response->assertStatus(503)->assertExactJson(['status' => 'unavailable']);
    expect((string) $response->getContent())->not->toContain('secret')->not->toContain('cache');
});

it('keeps the framework liveness endpoint untouched', function () {
    $this->get('/up')->assertOk();
});

it('hides /health/detailed from anonymous callers and invalid signatures with a 404', function () {
    $this->getJson('/health/detailed')->assertNotFound();

    $signed = URL::temporarySignedRoute('ops.health.detailed', now()->addMinutes(5));
    $this->getJson($signed.'x')->assertNotFound();
    $this->getJson(str_replace('/health/detailed', '/health/detailed?extra=1&', $signed))->assertNotFound();
});

it('refuses an expired signed link', function () {
    $signed = URL::temporarySignedRoute('ops.health.detailed', now()->addMinutes(5));

    $this->travel(10)->minutes();

    $this->getJson($signed)->assertNotFound();
});

it('serves details to a valid signed link', function () {
    $signed = URL::temporarySignedRoute('ops.health.detailed', now()->addMinutes(5));

    $response = $this->getJson($signed);

    $response->assertJsonStructure(['status', 'version', 'checked_at', 'counts', 'checks'])
        ->assertJsonCount(count(HealthCheckKey::cases()), 'checks');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->json('checks.database.status'))->toBe('ok');
});

it('never puts paths, secrets or raw error text in the detailed payload', function () {
    $signed = URL::temporarySignedRoute('ops.health.detailed', now()->addMinutes(5));

    $payload = (string) $this->getJson($signed)->getContent();

    expect($payload)->not->toContain(base_path())
        ->and($payload)->not->toContain(storage_path())
        ->and($payload)->not->toContain((string) config('database.connections.mysql.password') ?: '__none__')
        ->and($payload)->not->toContain((string) config('app.key'))
        ->and($payload)->not->toContain('PRIVATE KEY');
});

it('serves details to a signed-in user with the health permission only', function () {
    $this->actingAs(User::factory()->owner()->create());
    // Test ortamında yedek/zamanlayıcı denetimleri kritik olabilir (503); önemli olan 404 OLMAMASIDIR.
    expect($this->getJson('/health/detailed')->assertJsonStructure(['status', 'checks'])->getStatusCode())->toBeIn([200, 503]);

    foreach (['support', 'viewer'] as $role) {
        auth()->logout();
        $this->actingAs(User::factory()->{$role}()->create());
        $this->getJson('/health/detailed')->assertNotFound();
    }
});

it('answers 503 on the detailed endpoint when a check is critical', function () {
    OpsMigrations::forgetLastSchemaMigration();
    $signed = URL::temporarySignedRoute('ops.health.detailed', now()->addMinutes(5));

    $this->getJson($signed)->assertStatus(503)->assertJsonPath('status', 'critical')->assertJsonPath('checks.migrations.status', 'critical');
});

it('rate limits the public endpoint', function () {
    $last = null;

    foreach (range(1, 70) as $_) {
        $last = $this->getJson('/health');
    }

    $last->assertStatus(429);
});

it('prints a signed link from the command and rejects a bad lifetime', function () {
    $this->artisan('ops:health --signed-url=5')->expectsOutputToContain('/health/detailed?')->assertSuccessful();
    $this->artisan('ops:health --signed-url=0')->assertExitCode(2);
});
