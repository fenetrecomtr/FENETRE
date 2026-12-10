<?php

use Illuminate\Support\Facades\Http;
use Tests\Contract\ContractTestCase;

uses(ContractTestCase::class)->group('socket');

/*
| Sözleşme kapsamı C-28: gerçek HTTP soketiyle duman testi. Test sürecinin sahte kimliği/veritabanı gerçek bir sunucuya
| taşınamadığından bu test, ÇALIŞAN bir lisans sunucusu örneği verildiğinde (`LICENSE_SMOKE_URL`, örn. http://localhost:<port>/license)
| onun kök sağlık ucu ve imza yüzeyini kontrol eder; ortam değişkeni yoksa atlanır. Tam senaryolar `e2e/erp-live` içindedir.
*/

it('answers over a real socket with a signed invalid result, or a rate-limit error envelope', function () {
    $base = getenv('LICENSE_SMOKE_URL');

    if (! is_string($base) || $base === '') {
        $this->markTestSkipped('LICENSE_SMOKE_URL verilmedi.');
    }

    $response = Http::timeout(10)->asJson()->post(rtrim($base, '/').'/check', ['key' => 'AAAAA-AAAAA-AAAAA-AAAAA-AAAAA', 'domain' => 'smoke.example.test']);

    expect($response->status())->toBeIn([200, 429])
        ->and($response->header('Content-Type'))->toContain('application/json')
        ->and($response->header('Set-Cookie'))->toBe('');

    if ($response->status() === 200) {
        expect(array_keys($response->json()))->toBe(['payload', 'signature'])
            ->and(json_decode((string) $response->json('payload'), true)['status'] ?? null)->toBe('invalid');

        return;
    }

    // Hız sınırı: imzasız hata zarfı ve Retry-After başlığı.
    expect($response->json('error.code'))->toBe('rate_limited')
        ->and($response->json('error.message'))->toBeString()
        ->and((int) $response->header('Retry-After'))->toBeGreaterThan(0);
});
