<?php

use App\Providers\OpsServiceProvider;
use App\Support\Ops\Logging\MaskSensitiveData;
use Illuminate\Support\Facades\Log;

it('defines rotating topic channels with masking', function () {
    foreach (['daily', 'security', 'ops', 'slow'] as $channel) {
        expect(config("logging.channels.{$channel}.driver"))->toBe('daily')
            ->and(config("logging.channels.{$channel}.tap"))->toContain(MaskSensitiveData::class);
    }

    expect(config('logging.channels.single.tap'))->toContain(MaskSensitiveData::class)
        ->and(config('logging.channels.security.max_files'))->toBeGreaterThan(config('logging.channels.ops.max_files'));
});

it('writes masked context to the log file', function () {
    $path = storage_path('logs/ops-test-'.uniqid().'.log');

    config(['logging.channels.ops_test' => [
        'driver' => 'single',
        'path' => $path,
        'level' => 'debug',
        'tap' => [MaskSensitiveData::class],
    ]]);

    Log::channel('ops_test')->info('giris denemesi', ['password' => 'hunter2', 'user' => 'ayse']);

    $written = (string) file_get_contents($path);
    unlink($path);

    expect($written)->toContain('ayse')->toContain(config('ops.logging.mask'))->not->toContain('hunter2');
});

it('logs a slow query to the slow channel without bound values', function () {
    $path = storage_path('logs/slow-test-'.uniqid().'.log');

    config([
        'logging.channels.slow' => ['driver' => 'single', 'path' => $path, 'level' => 'warning'],
        'ops.logging.slow_query_ms' => 1,
    ]);
    Log::forgetChannel('slow');

    // Eşik 1 ms iken yapay yavaş sorgu: SLEEP sorguyu eşiğin üstüne taşır.
    (new OpsServiceProvider(app()))->boot();
    DB::select('select sleep(0.05), ? as secret_value', ['do-not-log-me']);

    $written = is_file($path) ? (string) file_get_contents($path) : '';
    is_file($path) && unlink($path);

    expect($written)->toContain('Yavaş sorgu')->not->toContain('do-not-log-me');
});

it('writes log files readable only by the owner and group (0640)', function () {
    foreach (['single', 'daily', 'security', 'ops', 'slow'] as $channel) {
        expect(config("logging.channels.{$channel}.permission"))->toBe(0640);
    }

    $path = storage_path('logs/ops-perm-'.uniqid().'.log');
    config(['logging.channels.ops_perm' => ['driver' => 'single', 'path' => $path, 'level' => 'debug', 'permission' => 0640]]);

    Log::channel('ops_perm')->info('izin denemesi');

    clearstatcache();
    $mode = fileperms($path) & 0777;
    unlink($path);

    expect($mode)->toBe(0640);
});
