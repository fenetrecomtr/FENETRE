<?php

use Tests\Support\ProjectFiles;

it('uses the dedicated ports for Reverb and Meilisearch and never the ERP ones', function () {
    expect(config('reverb.servers.reverb.port'))->toBe(8113)
        ->and(config('scout.meilisearch.host'))->toContain(':7713')
        ->and(config('reverb.servers.reverb.scaling.enabled'))->toBeFalse()
        ->and(config('reverb.apps.apps.0.accept_client_events_from'))->toBe('none');

    $offenders = [];

    foreach (ProjectFiles::in(['app', 'config', 'routes', 'resources/js', 'database'], ['php', 'js']) as $file) {
        // `config/ops.php` yasak (ERP) portların kendisini listeler.
        if ($file !== 'config/ops.php' && preg_match('/\b(8080|7700|7711)\b/', (string) file_get_contents(base_path($file)))) {
            $offenders[] = $file;
        }
    }

    expect($offenders)->toBe([]);
});

it('never allows a wildcard WebSocket origin', function () {
    expect(config('reverb.apps.apps.0.allowed_origins'))->not->toContain('*');
});

it('does not use the browser Notification API or push in any client script', function () {
    $offenders = [];

    foreach (ProjectFiles::in(['resources/js', 'public'], ['js']) as $file) {
        $source = (string) file_get_contents(base_path($file));

        if (preg_match('/Notification\.requestPermission|new\s+Notification\s*\(|showNotification|pushManager\.subscribe/', $source)) {
            $offenders[] = $file;
        }
    }

    expect($offenders)->toBe([]);
});

it('keeps secrets out of the client realtime script and ships it as a panel module', function () {
    $script = (string) file_get_contents(resource_path('js/panel/modules/realtime.js'));

    expect($script)->not->toMatch('/secret/i')
        ->and($script)->toContain('meta[name="panel-realtime"]')
        ->and($script)->not->toContain('jquery');
});
