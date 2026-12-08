<?php

use App\Models\Customer;
use App\Models\User;
use App\Services\Api\ApiScope;
use App\Services\Api\TokenService;

/*
| API testlerinin ortak yardımcıları. Jetonlar gerçek `TokenService` ile üretilir; böylece testler üretim yolunu sınar.
*/

/** Kullanıcı adına jeton üretir ve ham değeri döndürür. */
function apiToken(User $owner, array $scopes = [], array $ipAllowlist = [], ?int $days = null): string
{
    return app(TokenService::class)->issue($owner, 'test', array_map(
        static fn (ApiScope|string $scope): string => $scope instanceof ApiScope ? $scope->value : $scope,
        $scopes,
    ), $days, $ipAllowlist)->plainText;
}

/** Bearer başlıklı JSON istek başlıkları. */
function apiHeaders(string $plainToken, array $extra = []): array
{
    return ['Authorization' => 'Bearer '.$plainToken, 'Accept' => 'application/json', ...$extra];
}

/** Test müşterisi oluşturur. */
function apiCustomer(array $attributes = []): Customer
{
    return Customer::query()->create([
        'type' => 'organization',
        'name' => 'Test Customer',
        'email' => 'customer-'.uniqid().'@example.test',
        'locale' => 'tr',
        ...$attributes,
    ]);
}
