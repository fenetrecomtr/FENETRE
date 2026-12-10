<?php

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Tests\Support\Security\Measure;
use Tests\TestCase;

/*
| Eşzamanlı HTTP yükü (50 paralel lisans `check`): yalnız ayrılmış YEREL test örneğine karşı çalışır.
|
|   LOAD_BASE_URL=http://127.0.0.1:<port> LOAD_LICENSE_KEY=<anahtar> LOAD_DOMAIN=<alan adı> \
|   DB_DATABASE=<test veritabanı> php vendor/bin/pest tests/Load/HttpConcurrencyLoadTest.php
|
| Hedef örnekte lisans sınırları yükseltilmiş olmalıdır (aksi halde doğru olarak 429 alınır). Ana (1113) örneğe ya da
| paylaşılan e2e örneğine (1116) KARŞI ÇALIŞTIRILMAZ: IP başına sınırlar diğer çalışmaları etkiler.
| Değişken yoksa test atlanır (varsayılan koşu süreç içi testlerle yetinir).
*/

$base = getenv('LOAD_BASE_URL') ?: null;
$key = getenv('LOAD_LICENSE_KEY') ?: null;
$domain = getenv('LOAD_DOMAIN') ?: null;

uses(TestCase::class);

it('answers fifty concurrent license checks without a server error inside the latency budget', function () use ($base, $key, $domain) {
    $limits = require __DIR__.'/thresholds.php';
    $host = parse_url((string) $base, PHP_URL_HOST);
    $port = parse_url((string) $base, PHP_URL_PORT);

    // Yük yalnız yerel (loopback) ayrılmış örneğe gider; uzak/canlı adrese ve ana/paylaşılan e2e portlarına bindirilmez.
    expect($host)->toBeIn(['127.0.0.1', 'localhost', '[::1]', '::1'])
        ->and($port)->not->toBeIn([1112, 1113, 1116]);

    $started = hrtime(true);
    $responses = Http::pool(fn (Pool $pool) => array_map(
        fn (int $i) => $pool->as((string) $i)->timeout(30)->acceptJson()->post($base.'/license/check', ['key' => $key, 'domain' => $domain]),
        range(1, $limits['http_requests']),
    ));
    $elapsed = (hrtime(true) - $started) / 1_000_000;

    $statuses = array_map(fn ($response): int => $response instanceof Response ? $response->status() : 599, $responses);
    $durations = array_map(fn ($response): float => $response instanceof Response ? ($response->handlerStats()['total_time'] ?? 0) * 1000 : 30_000.0, $responses);

    expect(count(array_filter($statuses, fn (int $status): bool => $status >= 500)))->toBeLessThanOrEqual($limits['http_max_5xx'])
        ->and(array_values(array_unique($statuses)))->toBe([200])
        ->and(Measure::percentile($durations, 95))->toBeLessThan($limits['http_p95_ms'])
        ->and($elapsed)->toBeLessThan(30_000);
})->group('load')->skip(fn (): bool => $base === null || $key === null || $domain === null, 'Set LOAD_BASE_URL, LOAD_LICENSE_KEY and LOAD_DOMAIN to run the concurrent HTTP load test against an isolated local instance.');
