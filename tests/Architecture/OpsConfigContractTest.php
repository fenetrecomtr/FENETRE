<?php

use Illuminate\Support\Arr;

/*
| config/ops.php sözleşmesi: kodun okuduğu her `ops.*` anahtarı yapılandırmada tanımlı olmalı (ölü anahtar ve eksik
| varsayılan olmasın); kuyruk zaman aşımı ile yeniden deneme süresi arasındaki sistem değişmezi bozulmamalı.
*/

it('defines every ops config key that the application reads', function () {
    $missing = [];

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('app'), FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        preg_match_all("/config\('(ops\.[a-z0-9_.]+)'/", (string) file_get_contents($file->getPathname()), $matches);

        foreach ($matches[1] as $key) {
            if (! Arr::has(config()->all(), $key)) {
                $missing[$key] = true;
            }
        }
    }

    // `ops.backup.connection` ve `verify_database` bilinçli olarak null (varsayılana düşer) tanımlıdır; Arr::has null'ı da sayar.
    expect(array_keys($missing))->toBe([]);
});

it('keeps queue retry_after above the worker timeout plus the configured margin', function () {
    $margin = (int) config('ops.deploy.retry_after_margin');

    expect((int) config('queue.connections.database.retry_after'))->toBeGreaterThanOrEqual((int) config('ops.deploy.worker_timeout') + $margin)
        ->and((int) config('queue.connections.ops_long.retry_after'))->toBeGreaterThan((int) config('ops.backup.timeout_seconds'))
        ->and(config('ops.backup.queue.connection'))->toBe('ops_long')
        ->and(config('ops.deploy.queues'))->toContain('ops');
});

it('runs the dedicated ops queue worker with a timeout above the backup timeout', function () {
    $supervisor = (string) file_get_contents(base_path('deploy/supervisor/site.conf.example'));

    expect($supervisor)->toContain('queue:work ops_long --queue=ops')->toContain('--timeout=3600')
        ->and((int) config('ops.backup.timeout_seconds'))->toBeLessThanOrEqual(3600);
});
