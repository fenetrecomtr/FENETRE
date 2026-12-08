<?php

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\User;
use App\Services\Api\ApiScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/*
| Kimliksiz, yanlış kimlikli ve yetkisiz kapsamlı çağrılar: her genel/API/webhook ucu sessizce veri vermemeli.
| API yardımcıları (`apiToken`, `apiHeaders`) mevcut API testlerinden devralınır; burada yalnız saldırgan bakış açısı sınanır.
*/

require_once __DIR__.'/../../Feature/Api/ApiTestHelpers.php';

const V1_READ_ENDPOINTS = [
    '/api/v1/me',
    '/api/v1/customers',
    '/api/v1/licenses',
    '/api/v1/payments',
    '/api/v1/tickets',
];

it('refuses every authenticated API endpoint without a token', function (string $path) {
    $this->getJson($path)->assertUnauthorized()->assertJsonMissingPath('data');
})->with(V1_READ_ENDPOINTS);

it('refuses malformed, unknown and wrong-scheme credentials with the same status', function (string $header) {
    $this->getJson('/api/v1/me', ['Authorization' => $header])->assertUnauthorized();
})->with([
    'unknown bearer' => 'Bearer 1|'.'a1b2c3d4e5f6a7b8c9d0a1b2c3d4e5f6a7b8c9d0a1b2c3d4e5f6a7b8c9d0abcd',
    'empty bearer' => 'Bearer ',
    'basic scheme' => 'Basic YWRtaW46YWRtaW4=',
    'sql in token' => "Bearer ' OR '1'='1",
    'null byte' => "Bearer abc\0def",
]);

it('answers an unknown token and a revoked token identically so token existence does not leak', function () {
    $owner = User::factory()->owner()->create();
    $plain = apiToken($owner, [ApiScope::Access]);
    $owner->tokens()->delete();

    $revoked = $this->getJson('/api/v1/me', apiHeaders($plain));
    $unknown = $this->getJson('/api/v1/me', apiHeaders('9|'.str_repeat('z', 40)));

    expect($revoked->getStatusCode())->toBe($unknown->getStatusCode())
        ->and($revoked->json('type'))->toBe($unknown->json('type'));
});

it('rejects a token whose owner was deactivated', function () {
    User::factory()->owner()->create();
    $owner = User::factory()->owner()->create();
    $plain = apiToken($owner, [ApiScope::Access, ApiScope::CustomersRead]);
    // Gözlemci (model olayı) son Sahip'i korur; saldırı senaryosu doğrudan veritabanı değişimidir.
    User::query()->whereKey($owner->getKey())->update(['is_active' => false]);

    $this->getJson('/api/v1/customers', apiHeaders($plain))->assertStatus(401);
});

it('lets a token carry only scopes its owner role grants (role downgrade narrows the token)', function () {
    User::factory()->owner()->create();
    $owner = User::factory()->owner()->create();
    $plain = apiToken($owner, [ApiScope::Access, ApiScope::PaymentsRead]);
    $this->getJson('/api/v1/payments', apiHeaders($plain))->assertOk();

    // Rol düşünce jetonun kapsamı kendiliğinden daralır: Editör'ün ödeme okuma izni yoktur.
    User::query()->whereKey($owner->getKey())->update(['role' => UserRole::Editor->value]);

    $this->getJson('/api/v1/payments', apiHeaders($plain))->assertForbidden();
});

it('requires the exact scope for each resource', function (ApiScope $granted, string $path, int $expected) {
    $owner = User::factory()->owner()->create();
    $plain = apiToken($owner, [ApiScope::Access, $granted]);

    $this->getJson($path, apiHeaders($plain))->assertStatus($expected);
})->with([
    'customers scope reads customers' => [ApiScope::CustomersRead, '/api/v1/customers', 200],
    'customers scope cannot read licenses' => [ApiScope::CustomersRead, '/api/v1/licenses', 403],
    'licenses scope cannot read payments' => [ApiScope::LicensesRead, '/api/v1/payments', 403],
    'payments scope cannot read tickets' => [ApiScope::PaymentsRead, '/api/v1/tickets', 403],
]);

it('refuses a ticket reply with a read-only scope', function () {
    $plain = apiToken(User::factory()->owner()->create(), [ApiScope::Access, ApiScope::TicketsRead]);

    $this->postJson('/api/v1/tickets/01ARZ3NDEKTSV4RRFFQ69G5FAV/replies', ['body' => 'x'], apiHeaders($plain))->assertForbidden();
});

it('answers a foreign or guessed public id and a numeric id with 404 and no record data', function (string $identifier) {
    $owner = User::factory()->owner()->create();
    $plain = apiToken($owner, [ApiScope::Access, ApiScope::CustomersRead]);
    $customer = Customer::query()->create(['type' => 'organization', 'name' => 'Real Customer', 'email' => 'real@example.test', 'locale' => 'tr']);

    $response = $this->getJson('/api/v1/customers/'.$identifier, apiHeaders($plain));

    $response->assertNotFound();
    expect($response->getContent())->not->toContain('Real Customer')->not->toContain($customer->email);
})->with([
    'numeric internal id' => '1',
    'guessed ulid' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
    'ulid with wrong case padding' => '01arz3ndektsv4rrffq69g5fav',
    'sql tautology' => '1OR1',
]);

it('never exposes the numeric internal id in API resources', function () {
    $owner = User::factory()->owner()->create();
    $plain = apiToken($owner, [ApiScope::Access, ApiScope::CustomersRead]);
    Customer::query()->create(['type' => 'organization', 'name' => 'Id Probe', 'email' => 'idprobe@example.test', 'locale' => 'tr']);

    $row = $this->getJson('/api/v1/customers', apiHeaders($plain))->assertOk()->json('data.0');

    expect($row['id'])->toMatch('/^[0-9A-HJKMNP-TV-Z]{26}$/')->and($row)->not->toHaveKey('public_id');
});

it('does not set cookies on API responses and marks them non-cacheable', function () {
    $owner = User::factory()->owner()->create();
    $plain = apiToken($owner, [ApiScope::Access]);

    $response = $this->getJson('/api/v1/me', apiHeaders($plain))->assertOk();

    expect($response->headers->getCookies())->toBe([])
        ->and((string) $response->headers->get('Cache-Control'))->toMatch('/no-store|private|no-cache/');
});

it('does not accept a session-authenticated user on the token API (no cookie mode)', function () {
    $this->actingAs(User::factory()->owner()->create());

    $this->getJson('/api/v1/me')->assertUnauthorized();
});

it('requires a license key for the ERP support API and rejects non-JSON bodies', function () {
    $this->postJson('/api/support/v1/tickets', [])->assertStatus(422)->assertJsonMissingPath('data.ticket');
    $this->call('POST', '/api/support/v1/tickets', [], [], [], ['CONTENT_TYPE' => 'text/plain'], 'x')->assertStatus(415);
});
