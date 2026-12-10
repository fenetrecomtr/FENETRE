<?php

use App\Services\Api\ApiOperation;
use App\Services\Api\ApiScope;
use App\Services\Api\OpenApiBuilder;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(fn () => RateLimiter::clear('api-v1:ip:127.0.0.1'));

it('documents every api/v1 route', function (): void {
    expect(app(OpenApiBuilder::class)->undocumentedRoutes())->toBe([]);
});

it('builds a structurally valid OpenAPI 3.1 document with scope information', function (): void {
    $document = app(OpenApiBuilder::class)->build();

    expect($document['openapi'])->toBe('3.1.0')
        ->and($document['info'])->toHaveKeys(['title', 'version'])
        ->and($document['components']['securitySchemes']['bearerAuth']['scheme'])->toBe('bearer')
        ->and($document['paths'])->toHaveKeys(['/customers', '/customers/{publicId}', '/licenses', '/tickets/{publicId}/replies', '/payments', '/ping', '/me']);

    expect($document['paths']['/licenses']['get']['security'])->toBe([['bearerAuth' => [ApiScope::LicensesRead->value]]])
        ->and($document['paths']['/tickets/{publicId}/replies']['post']['x-required-scope'])->toBe('tickets:reply')
        ->and($document['paths']['/ping']['get']['security'])->toBe([])
        ->and($document['paths']['/tickets/{publicId}/replies']['post']['requestBody']['content']['application/json']['schema']['required'])->toBe(['body']);

    foreach ($document['paths'] as $methods) {
        foreach ($methods as $operation) {
            foreach (array_keys($operation['responses']) as $status) {
                expect((int) $status)->toBeGreaterThanOrEqual(200);
            }
        }
    }
});

it('never lists the license key as a schema property', function (): void {
    $properties = array_keys(app(OpenApiBuilder::class)->build()['components']['schemas']['License']['properties']);

    expect($properties)->not->toContain('key')->not->toContain('key_hash')->toContain('key_hint');
});

it('serves the document publicly and hides it when docs are not public', function (): void {
    $this->getJson('/api/v1/openapi.json')->assertOk()->assertJsonPath('openapi', '3.1.0');

    config(['api.docs_public' => false]);

    $this->getJson('/api/v1/openapi.json')->assertNotFound();
});

it('keeps the generated document stable between builds', function (): void {
    expect(app(OpenApiBuilder::class)->build())->toEqual(app(OpenApiBuilder::class)->build());
});

it('documents extra error codes under their own HTTP status and merges codes sharing a status', function (): void {
    $document = app(OpenApiBuilder::class)->build();

    expect($document['paths']['/tickets/{publicId}/replies']['post']['responses'])->toHaveKey('409');

    $operation = new ApiOperation(summary: 'x', tag: 'x', errors: ['first_conflict' => 409, 'second_conflict' => 409, 'gone' => 410]);
    $schemas = [];
    $responses = (new ReflectionMethod(OpenApiBuilder::class, 'responses'))->invokeArgs(app(OpenApiBuilder::class), [$operation, false, &$schemas]);

    expect($responses['409']['description'])->toBe('first_conflict, second_conflict')
        ->and($responses['410']['description'])->toBe('gone');
});
