<?php

use App\Models\Api\ApiRequestLog;
use App\Models\Api\PersonalAccessToken;
use App\Models\User;
use App\Services\Api\ApiScope;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\RateLimiter;

require_once __DIR__.'/ApiTestHelpers.php';

beforeEach(fn () => RateLimiter::clear('api-v1:ip:127.0.0.1'));

it('logs authenticated requests without query string, body or headers', function (): void {
    $owner = User::factory()->admin()->create();
    $plain = apiToken($owner, [ApiScope::CustomersRead]);

    $this->getJson('/api/v1/customers?status=active&fields=name', apiHeaders($plain, ['User-Agent' => 'contract-test/1.0']))->assertOk();

    $log = ApiRequestLog::query()->latest('id')->firstOrFail();

    expect($log->method)->toBe('GET')
        ->and($log->path)->toBe('/api/v1/customers')
        ->and($log->route_name)->toBe('api.v1.customers.index')
        ->and($log->status)->toBe(200)
        ->and($log->user_id)->toBe($owner->getKey())
        ->and($log->token_id)->toBe(PersonalAccessToken::query()->latest('id')->value('id'))
        ->and($log->user_agent)->toBe('contract-test/1.0')
        ->and($log->request_id)->not->toBeEmpty()
        ->and(json_encode($log->getAttributes()))->not->toContain($plain)->not->toContain('status=active');
});

it('logs failed authentication without a token reference', function (): void {
    $this->getJson('/api/v1/me', apiHeaders('1|stolen-token-value'))->assertUnauthorized();

    $log = ApiRequestLog::query()->latest('id')->firstOrFail();

    expect($log->status)->toBe(401)->and($log->token_id)->toBeNull()
        ->and(json_encode($log->getAttributes()))->not->toContain('stolen-token-value');
});

it('prunes logs older than the retention period', function (): void {
    ApiRequestLog::query()->create(['method' => 'GET', 'path' => '/old', 'status' => 200, 'duration_ms' => 1, 'ip' => '127.0.0.1', 'created_at' => now()->subDays(31)]);
    ApiRequestLog::query()->create(['method' => 'GET', 'path' => '/new', 'status' => 200, 'duration_ms' => 1, 'ip' => '127.0.0.1', 'created_at' => now()->subDays(2)]);

    Artisan::call('api:prune');

    expect(ApiRequestLog::query()->pluck('path')->all())->toBe(['/new']);
});
