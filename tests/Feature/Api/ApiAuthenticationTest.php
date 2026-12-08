<?php

use App\Models\Api\PersonalAccessToken;
use App\Models\User;
use App\Services\Api\ApiScope;
use App\Services\Api\TokenService;
use Illuminate\Support\Facades\RateLimiter;

require_once __DIR__.'/ApiTestHelpers.php';

beforeEach(fn () => RateLimiter::clear('api-auth-failures:127.0.0.1'));

it('rejects requests without a token with a problem+json 401', function (): void {
    $this->getJson('/api/v1/me')
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('code', 'unauthenticated')
        ->assertJsonPath('status', 401);
});

it('rejects invalid, expired and revoked tokens', function (): void {
    $owner = User::factory()->admin()->create();

    $this->getJson('/api/v1/me', apiHeaders('999|invalid'))->assertUnauthorized();

    $expired = app(TokenService::class)->issue($owner, 'expired', []);
    $expired->token->forceFill(['expires_at' => now()->subMinute()])->save();
    $this->getJson('/api/v1/me', apiHeaders($expired->plainText))->assertUnauthorized();

    $revoked = app(TokenService::class)->issue($owner, 'revoked', []);
    app(TokenService::class)->revoke($revoked->token, $owner);
    $this->getJson('/api/v1/me', apiHeaders($revoked->plainText))->assertUnauthorized();
});

it('accepts a valid token and reports the effective scopes', function (): void {
    $owner = User::factory()->admin()->create();
    $plain = apiToken($owner, [ApiScope::CustomersRead]);

    $this->getJson('/api/v1/me', apiHeaders($plain))
        ->assertOk()
        ->assertJsonPath('data.owner.id', $owner->public_id)
        ->assertJsonPath('data.scopes', ['api:access', 'customers:read']);
});

it('rejects tokens of inactive owners', function (): void {
    $owner = User::factory()->admin()->create();
    $plain = apiToken($owner);
    $owner->forceFill(['is_active' => false])->save();

    $this->getJson('/api/v1/me', apiHeaders($plain))->assertUnauthorized();
});

it('rejects requests from IP addresses outside the token allowlist', function (): void {
    $owner = User::factory()->admin()->create();
    $plain = apiToken($owner, [], ['203.0.113.0/24']);

    $this->getJson('/api/v1/me', apiHeaders($plain))->assertForbidden()->assertJsonPath('code', 'ip_not_allowed');

    $allowed = apiToken($owner, [], ['127.0.0.1']);
    $this->getJson('/api/v1/me', apiHeaders($allowed))->assertOk();
});

it('denies endpoints outside the token scopes with the required scope in the body', function (): void {
    $owner = User::factory()->admin()->create();
    $plain = apiToken($owner, [ApiScope::CustomersRead]);

    $this->getJson('/api/v1/licenses', apiHeaders($plain))
        ->assertForbidden()
        ->assertJsonPath('code', 'insufficient_scope')
        ->assertJsonPath('required_scope', 'licenses:read');
});

it('narrows the effective scope when the owner role loses the permission', function (): void {
    $owner = User::factory()->admin()->create();
    $plain = apiToken($owner, [ApiScope::LicensesRead]);

    $this->getJson('/api/v1/licenses', apiHeaders($plain))->assertOk();

    User::query()->whereKey($owner->getKey())->update(['role' => 'editor']);

    // Editör rolü lisansları göremez: jeton kapsamı hâlâ kayıtlı olsa da kesişim boş kalır.
    $this->getJson('/api/v1/licenses', apiHeaders($plain))->assertForbidden();
});

it('returns 503 when the API is disabled', function (): void {
    config(['api.enabled' => false]);

    $this->getJson('/api/v1/me')->assertStatus(503)->assertJsonPath('code', 'api_disabled');
});

it('blocks an IP after repeated failed authentication attempts', function (): void {
    config(['api.auth_failure_limit_per_minute' => 3]);

    foreach (range(1, 3) as $ignored) {
        $this->getJson('/api/v1/me', apiHeaders('1|wrong'))->assertUnauthorized();
    }

    $this->getJson('/api/v1/me', apiHeaders('1|wrong'))->assertStatus(429)->assertHeader('Retry-After');
});

it('stores last use time and IP on the token', function (): void {
    $owner = User::factory()->admin()->create();
    $plain = apiToken($owner);

    $this->getJson('/api/v1/me', apiHeaders($plain))->assertOk();

    $token = PersonalAccessToken::query()->latest('id')->firstOrFail();
    expect($token->last_used_ip)->toBe('127.0.0.1')->and($token->last_used_at)->not->toBeNull();
});
