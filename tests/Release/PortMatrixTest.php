<?php

use Tests\Support\ProjectFiles;
use Tests\TestCase;

uses(TestCase::class);

/*
| Port ve servis matrisi: uygulama 1113, Vite 5183, Reverb 8113, Meilisearch 7713; uçtan uca yardımcıları
| 1114/1115/1116. Başka bir ürünün portları (1112, 8080, 7700) şablonlarda ve yapılandırmada bulunamaz.
*/

const RELEASE_PORTS = ['app' => 1113, 'vite' => 5183, 'reverb' => 8113, 'meilisearch' => 7713, 'erp_copy' => 1114, 'payment_stub' => 1115, 'e2e_app' => 1116];

it('defines the fixed port table once and without duplicates', function () {
    $ports = config('ops.ports');

    expect($ports)->toBe(RELEASE_PORTS)
        ->and(array_unique($ports))->toHaveCount(count($ports))
        ->and(array_intersect($ports, config('ops.reserved_foreign_ports')))->toBe([]);
});

it('repeats the service ports in the environment template and the deploy templates', function () {
    $env = ProjectFiles::read('.env.example');

    expect($env)->toContain('SERVER_PORT=1113')->toContain('VITE_PORT=5183')->toContain('REVERB_PORT=8113')->toContain(':7713');
    expect(ProjectFiles::read('vite.config.js'))->toContain('5183');
    expect(ProjectFiles::read('deploy/nginx/site.conf.example'))->toContain('1113')->toContain('8113');
    expect(ProjectFiles::read('deploy/supervisor/site.conf.example'))->toContain('8113');
    expect(ProjectFiles::read('deploy/env.production.example'))->toContain('SERVER_PORT=1113')->toContain('7713')->toContain('8113');
});

it('contains no foreign product port in templates or deploy files', function () {
    $files = ['.env.example', 'deploy/env.production.example', 'deploy/nginx/site.conf.example', 'deploy/supervisor/site.conf.example', 'vite.config.js', 'playwright.config.js'];

    foreach ($files as $file) {
        // Yorum satırları ("ERP'deki 8080 ile çakışmaz") yalnız açıklamadır; yapılandırma satırları denetlenir.
        $code = preg_replace('/^\s*(#|\/\/|\*|\/\*).*$/m', '', ProjectFiles::read($file));

        expect(preg_match('/(?<![0-9])(1112|8080|7700)(?![0-9])/', (string) $code))->toBe(0, "{$file} yabancı port içeriyor");
    }
});
