<?php

use App\Support\Ops\Logging\SensitiveDataProcessor;
use Monolog\Level;
use Monolog\LogRecord;

/** Test için bir günlük kaydı oluşturur. */
function opsLogRecord(string $message, array $context = [], array $extra = []): LogRecord
{
    return new LogRecord(new DateTimeImmutable, 'test', Level::Info, $message, $context, $extra);
}

it('masks sensitive keys at any depth, case-insensitively', function () {
    $processor = new SensitiveDataProcessor(['password', 'token', 'api_key'], '[gizlendi]');

    $record = $processor(opsLogRecord('giris', [
        'email_domain' => 'example.com',
        'Password' => 'hunter2',
        'nested' => ['access_token' => 'abc', 'safe' => 'ok', 'deeper' => ['STRIPE_API_KEY' => 'k']],
    ], ['reset_token' => 'zzz']));

    expect($record->context['Password'])->toBe('[gizlendi]')
        ->and($record->context['email_domain'])->toBe('example.com')
        ->and($record->context['nested']['access_token'])->toBe('[gizlendi]')
        ->and($record->context['nested']['safe'])->toBe('ok')
        ->and($record->context['nested']['deeper']['STRIPE_API_KEY'])->toBe('[gizlendi]')
        ->and($record->extra['reset_token'])->toBe('[gizlendi]');
});

it('hides bearer credentials in messages and string values', function () {
    $processor = new SensitiveDataProcessor([], '[gizlendi]');

    $record = $processor(opsLogRecord('Istek Bearer abc.DEF-123 ile yapildi', ['header' => 'Bearer s3cr3t=']));

    expect($record->message)->toBe('Istek Bearer [gizlendi] ile yapildi')
        ->and($record->context['header'])->toBe('Bearer [gizlendi]');
});

it('leaves harmless records and non-string values unchanged', function () {
    $processor = new SensitiveDataProcessor(['password'], '[gizlendi]');

    $record = $processor(opsLogRecord('plain', ['count' => 5, 'ok' => true, 'ratio' => 1.5]));

    expect($record->message)->toBe('plain')->and($record->context)->toBe(['count' => 5, 'ok' => true, 'ratio' => 1.5]);
});
