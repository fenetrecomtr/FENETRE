<?php

namespace App\Services\Api;

use App\Http\Resources\Api\ApiResource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rules\Enum;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

/**
 * OpenAPI 3.1 belgesini kodun kendisinden üretir (harici paket yok): rota tablosu + `#[ApiOperation]` öznitelikleri +
 * `ApiResource::schema()` + FormRequest kuralları. Belge kodla birlikte değiştiği için kayma olmaz;
 * `api/v1` altındaki öznitelik taşımayan rota `undocumentedRoutes()` ile yakalanır (mimari test).
 */
class OpenApiBuilder
{
    /** Rota adı öneki: API v1 rotalarının tamamı bu önekle adlandırılır. */
    public const ROUTE_NAME_PREFIX = 'api.v1.';

    /** @return array<string, mixed> */
    public function build(): array
    {
        $paths = [];
        $schemas = ['Problem' => $this->problemSchema()];

        foreach ($this->documentedRoutes() as [$route, $operation]) {
            $path = '/'.ltrim(substr($route->uri(), strlen('api/v1')), '/');
            $path = $path === '/' ? '/' : rtrim($path, '/');

            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $paths[$path][strtolower($method)] = $this->operation($route, $operation, $schemas);
            }
        }

        ksort($paths);

        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => (string) config('app.name').' API',
                'version' => 'v1',
                'description' => __('api.openapi.description'),
            ],
            'servers' => [['url' => url('/api/v1')]],
            'tags' => $this->tags($paths),
            'paths' => $paths,
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'description' => __('api.openapi.security'),
                    ],
                ],
                'schemas' => $schemas,
            ],
        ];
    }

    /**
     * Öznitelik taşımayan `api/v1` rotalarının adları (boş olmalıdır).
     *
     * @return list<string>
     */
    public function undocumentedRoutes(): array
    {
        $missing = [];

        foreach ($this->v1Routes() as $route) {
            if ($this->operationOf($route) === null) {
                $missing[] = implode('|', $route->methods()).' '.$route->uri();
            }
        }

        return $missing;
    }

    /** @return list<array{0: LaravelRoute, 1: ApiOperation}> */
    private function documentedRoutes(): array
    {
        $documented = [];

        foreach ($this->v1Routes() as $route) {
            $operation = $this->operationOf($route);

            if ($operation !== null) {
                $documented[] = [$route, $operation];
            }
        }

        return $documented;
    }

    /** @return list<LaravelRoute> */
    private function v1Routes(): array
    {
        return array_values(array_filter(
            Route::getRoutes()->getRoutes(),
            static fn (LaravelRoute $route): bool => str_starts_with((string) $route->getName(), self::ROUTE_NAME_PREFIX) && ! $route->isFallback,
        ));
    }

    private function operationOf(LaravelRoute $route): ?ApiOperation
    {
        $action = $route->getAction('uses');

        if (! is_string($action)) {
            return null;
        }

        [$class, $method] = str_contains($action, '@') ? explode('@', $action, 2) : [$action, '__invoke'];

        if (! method_exists($class, $method)) {
            return null;
        }

        $attributes = (new ReflectionMethod($class, $method))->getAttributes(ApiOperation::class);

        return $attributes === [] ? null : $attributes[0]->newInstance();
    }

    /**
     * @param  array<string, mixed>  $schemas
     * @return array<string, mixed>
     */
    private function operation(LaravelRoute $route, ApiOperation $operation, array &$schemas): array
    {
        $isPost = in_array('POST', $route->methods(), true);
        $parameters = array_map(
            static fn (string $name): array => ['name' => $name, 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string', 'minLength' => 26, 'maxLength' => 26]],
            $route->parameterNames(),
        );

        $body = null;

        if ($operation->request !== null) {
            $rules = $this->rulesOf($operation->request);

            if ($isPost) {
                $body = ['required' => true, 'content' => ['application/json' => ['schema' => $this->bodySchema($rules)]]];
            } else {
                $parameters = [...$parameters, ...$this->queryParameters($rules)];
            }
        }

        $result = [
            'operationId' => (string) str_replace('.', '_', (string) $route->getName()),
            'summary' => $operation->summary,
            'tags' => [$operation->tag],
            'parameters' => $parameters,
            'responses' => $this->responses($operation, $isPost, $schemas),
        ];

        if ($body !== null) {
            $result['requestBody'] = $body;
        }

        if ($operation->scope !== null) {
            $result['security'] = [['bearerAuth' => [$operation->scope->value]]];
            $result['x-required-scope'] = $operation->scope->value;
        } else {
            $result['security'] = [];
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $schemas
     * @return array<int|string, mixed>
     */
    private function responses(ApiOperation $operation, bool $isPost, array &$schemas): array
    {
        $problem = fn (string $description): array => [
            'description' => $description,
            'content' => ['application/problem+json' => ['schema' => ['$ref' => '#/components/schemas/Problem']]],
        ];

        $responses = [];
        $successStatus = $isPost && $operation->response !== null ? '201' : '200';

        if ($operation->response !== null && is_subclass_of($operation->response, ApiResource::class)) {
            $name = $this->schemaName($operation->response);
            $schemas[$name] ??= ['type' => 'object', 'properties' => $operation->response::schema()];
            $ref = ['$ref' => '#/components/schemas/'.$name];

            $responses[$successStatus] = [
                'description' => __('api.openapi.ok'),
                'content' => ['application/json' => ['schema' => $operation->list
                    ? ['type' => 'object', 'properties' => [
                        'data' => ['type' => 'array', 'items' => $ref],
                        'links' => ['type' => 'object', 'properties' => ['next' => ['type' => ['string', 'null']], 'prev' => ['type' => ['string', 'null']]]],
                        'meta' => ['type' => 'object', 'properties' => ['per_page' => ['type' => 'integer'], 'next_cursor' => ['type' => ['string', 'null']], 'prev_cursor' => ['type' => ['string', 'null']]]],
                    ]]
                    : ['type' => 'object', 'properties' => ['data' => $ref]]]],
            ];
        } else {
            $responses[$successStatus] = ['description' => __('api.openapi.ok'), 'content' => ['application/json' => ['schema' => ['type' => 'object']]]];
        }

        if ($operation->scope !== null) {
            $responses['401'] = $problem(__('api.openapi.unauthenticated'));
            $responses['403'] = $problem(__('api.openapi.forbidden'));
        }

        if ($operation->request !== null) {
            $responses['422'] = $problem(__('api.openapi.validation_failed'));
        }

        // Ek hata kodları HTTP durumuna göre gruplanır: aynı duruma düşen kodlar tek yanıtta birleşir.
        $codesByStatus = [];

        foreach ($operation->errors as $code => $status) {
            $codesByStatus[$status][] = $code;
        }

        foreach ($codesByStatus as $status => $codes) {
            $responses[(string) $status] = $problem(implode(', ', $codes));
        }

        $responses['429'] = $problem(__('api.openapi.rate_limited'));

        return $responses;
    }

    /** @return array<string, mixed> */
    private function problemSchema(): array
    {
        return [
            'type' => 'object',
            'description' => 'RFC 9457 problem details.',
            'properties' => [
                'type' => ['type' => 'string'],
                'title' => ['type' => 'string'],
                'status' => ['type' => 'integer'],
                'code' => ['type' => 'string', 'description' => 'Stable machine readable error code.'],
                'detail' => ['type' => 'string'],
                'request_id' => ['type' => 'string'],
                'errors' => ['type' => 'object', 'description' => 'Field errors (validation failures only).'],
            ],
            'required' => ['type', 'title', 'status', 'code'],
        ];
    }

    /**
     * @param  class-string  $requestClass
     * @return array<string, mixed>
     */
    private function rulesOf(string $requestClass): array
    {
        $request = new $requestClass;

        return $request instanceof FormRequest && method_exists($request, 'rules') ? $request->rules() : [];
    }

    /**
     * @param  array<string, mixed>  $rules
     * @return list<array<string, mixed>>
     */
    private function queryParameters(array $rules): array
    {
        $parameters = [];

        foreach ($rules as $name => $rule) {
            $parameters[] = ['name' => $name, 'in' => 'query', 'required' => false, 'schema' => $this->propertySchema((array) $rule)];
        }

        return $parameters;
    }

    /**
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private function bodySchema(array $rules): array
    {
        $properties = [];
        $required = [];

        foreach ($rules as $name => $rule) {
            $rule = (array) $rule;
            $properties[$name] = $this->propertySchema($rule);

            if (in_array('required', $rule, true)) {
                $required[] = $name;
            }
        }

        return ['type' => 'object', 'properties' => $properties, 'required' => $required];
    }

    /**
     * @param  array<int, mixed>  $rules
     * @return array<string, mixed>
     */
    private function propertySchema(array $rules): array
    {
        $schema = ['type' => 'string'];

        foreach ($rules as $rule) {
            if ($rule === 'integer') {
                $schema['type'] = 'integer';
            } elseif ($rule === 'boolean') {
                $schema['type'] = 'boolean';
            } elseif ($rule === 'date') {
                $schema['format'] = 'date-time';
            } elseif ($rule instanceof Enum) {
                $type = (new ReflectionProperty($rule, 'type'))->getValue($rule);
                $schema['enum'] = array_map(static fn ($case): string|int => $case->value, $type::cases());
            } elseif (is_string($rule) && str_starts_with($rule, 'max:')) {
                $schema[$schema['type'] === 'integer' ? 'maximum' : 'maxLength'] = (int) substr($rule, 4);
            } elseif (is_string($rule) && str_starts_with($rule, 'min:')) {
                $schema[$schema['type'] === 'integer' ? 'minimum' : 'minLength'] = (int) substr($rule, 4);
            }
        }

        return $schema;
    }

    /**
     * `App\Http\Resources\Api\CustomerResource` -> `Customer`.
     *
     * @param  class-string  $resourceClass
     */
    private function schemaName(string $resourceClass): string
    {
        return preg_replace('/Resource$/', '', (new ReflectionClass($resourceClass))->getShortName()) ?? 'Resource';
    }

    /**
     * @param  array<string, mixed>  $paths
     * @return list<array<string, string>>
     */
    private function tags(array $paths): array
    {
        $names = [];

        foreach ($paths as $methods) {
            foreach ((array) $methods as $operation) {
                foreach ((array) ($operation['tags'] ?? []) as $tag) {
                    $names[$tag] = true;
                }
            }
        }

        ksort($names);

        return array_map(static fn (string $tag): array => ['name' => $tag, 'description' => __('api.tags.'.$tag)], array_keys($names));
    }
}
