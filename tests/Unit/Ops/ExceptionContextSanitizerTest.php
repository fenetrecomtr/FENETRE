<?php

use App\Support\Ops\ExceptionContextSanitizer;
use App\Support\Ops\Logging\SensitiveDataProcessor;
use Monolog\Level;
use Monolog\LogRecord;

it('masks secrets that exception messages tend to carry', function (string $input, string $secret) {
    expect(ExceptionContextSanitizer::sanitize($input, '[x]'))->not->toContain($secret)->toContain('[x]');
})->with([
    'bearer token' => ['Request failed: Authorization Bearer abc.DEF-123', 'abc.DEF-123'],
    'password field' => ['Access denied (password=hunter2)', 'hunter2'],
    'token header style' => ['token: s3cr3t-value', 's3cr3t-value'],
    'api key query' => ['GET /v1/charge?api_key=sk_live_123&a=1', 'sk_live_123'],
    'url credentials' => ['SQLSTATE[HY000] mysql://app:p4ss@db.internal/site', 'p4ss'],
    'license key' => ['Key ABCDE-23456-FGHJK-MNPQR-STVWX rejected', 'ABCDE-23456-FGHJK-MNPQR-STVWX'],
]);

it('keeps ordinary text readable', function () {
    $text = 'Table users was not found in database site on host db.internal';

    expect(ExceptionContextSanitizer::sanitize($text))->toBe($text);
});

it('is applied to log messages by the channel processor', function () {
    $processor = SensitiveDataProcessor::fromConfig();
    $record = $processor(new LogRecord(new DateTimeImmutable, 'ops', Level::Warning, 'failed', ['message' => 'dsn mysql://u:topsecret@h/db']));

    expect($record->context['message'])->not->toContain('topsecret');
});
