<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

require_once __DIR__.'/ApiTestHelpers.php';

beforeEach(function (): void {
    RateLimiter::clear('api-v1:ip:127.0.0.1');
    config(['api.rate_limit_per_minute' => 120]);
});

it('answers the 121st request within a minute with 429 and Retry-After', function (): void {
    $plain = apiToken(User::factory()->admin()->create());

    foreach (range(1, 120) as $ignored) {
        $this->getJson('/api/v1/me', apiHeaders($plain))->assertOk();
    }

    $this->getJson('/api/v1/me', apiHeaders($plain))
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertHeader('X-RateLimit-Remaining', '0')
        ->assertJsonPath('code', 'rate_limited');
});

it('counts every token independently', function (): void {
    config(['api.rate_limit_per_minute' => 2]);
    $owner = User::factory()->admin()->create();
    $first = apiToken($owner);
    $second = apiToken($owner);

    $this->getJson('/api/v1/me', apiHeaders($first))->assertOk();
    $this->getJson('/api/v1/me', apiHeaders($first))->assertOk();
    $this->getJson('/api/v1/me', apiHeaders($first))->assertStatus(429);

    $this->getJson('/api/v1/me', apiHeaders($second))->assertOk();
});

it('limits unauthenticated endpoints per IP', function (): void {
    config(['api.rate_limit_per_minute' => 2]);

    $this->getJson('/api/v1/ping')->assertOk()->assertHeader('X-RateLimit-Remaining', '1');
    $this->getJson('/api/v1/ping')->assertOk();
    $this->getJson('/api/v1/ping')->assertStatus(429);
});

it('rate limits unknown v1 paths too, so scanning them cannot flood the request log', function (): void {
    config(['api.rate_limit_per_minute' => 2]);

    foreach (['get', 'post'] as $method) {
        RateLimiter::clear('api-v1:ip:127.0.0.1');
        $this->{$method.'Json'}('/api/v1/nothing-here')->assertNotFound();
        $this->{$method.'Json'}('/api/v1/nothing-here')->assertNotFound();
        $this->{$method.'Json'}('/api/v1/nothing-here')->assertStatus(429)->assertJsonPath('code', 'rate_limited');
    }
});
