<?php

use Illuminate\Contracts\Queue\ShouldQueue;

/*
| Kuyruk işlerinin zaman aşımı, çalıştıkları bağlantının `retry_after` değerinin payı kadar altında kalmalıdır; aksi halde
| uzun süren iş bitmeden ikinci işçiye yeniden dağıtılır (çift çalışma, sahte "çok deneme" hatası). Uzun işler
| uzun ömürlü `ops_long` bağlantısına (`ops.backup.queue.connection`) yönlendirilir.
*/

/** @return list<class-string> */
function queuedJobClasses(): array
{
    $classes = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path())) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $class = 'App\\'.str_replace(['/', '.php'], ['\\', ''], substr($file->getPathname(), strlen(app_path()) + 1));

        if (class_exists($class) && is_subclass_of($class, ShouldQueue::class) && ! (new ReflectionClass($class))->isAbstract()) {
            $classes[] = $class;
        }
    }

    return $classes;
}

it('keeps every queued job timeout below the retry_after of its connection', function () {
    $margin = (int) config('ops.deploy.retry_after_margin');
    $offenders = [];

    foreach (queuedJobClasses() as $class) {
        $reflection = new ReflectionClass($class);
        $timeout = $reflection->getDefaultProperties()['timeout'] ?? null;

        if ($timeout === null) {
            continue;
        }

        $source = (string) file_get_contents((string) $reflection->getFileName());
        $onLongConnection = str_contains($source, 'ops.backup.queue.connection') || str_contains($source, 'licensing.release_queue.connection');
        $retryAfter = (int) config('queue.connections.'.($onLongConnection ? 'ops_long' : 'database').'.retry_after');

        if ($timeout > $retryAfter - $margin) {
            $offenders[] = "{$class} (timeout {$timeout} sn, retry_after {$retryAfter} sn)";
        }
    }

    expect($offenders)->toBe([]);
});
