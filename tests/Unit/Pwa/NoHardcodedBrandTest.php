<?php

/** Marka, alan adı ve e-posta kodda sabitlenmez: PWA kaynakları yalnızca ayarlardan okur. */
it('contains no brand, domain or contact constants in the PWA sources', function () {
    $files = [
        ...glob(app_path('Support/Pwa/*.php')),
        ...glob(app_path('Http/Controllers/Pwa/*.php')),
        app_path('Settings/PwaSettings.php'),
        app_path('Filament/Pages/ManagePwaSettings.php'),
        base_path('routes/pwa.php'),
        base_path('config/pwa.php'),
        ...glob(resource_path('pwa/*.js')),
        ...glob(resource_path('views/pwa/*.blade.php')),
        ...glob(resource_path('js/pwa/*.js')),
        resource_path('js/panel/pwa.js'),
    ];

    expect(glob(resource_path('pwa/*.js')))->not->toBeEmpty();

    foreach ($files as $file) {
        expect(file_get_contents($file))->not->toMatch('/fenetre|\.com\.tr|@[a-z0-9-]+\.[a-z]{2,}/i', $file);
    }
});

it('uses the panel path from configuration instead of a literal', function () {
    foreach (glob(app_path('Support/Pwa/*.php')) as $file) {
        expect(file_get_contents($file))->not->toMatch("#['\"]/admin#", $file);
    }
});

it('derives the cache prefix from the app name or PWA_CACHE_PREFIX, never from a secret', function () {
    $config = file_get_contents(base_path('config/pwa.php'));

    expect($config)->toContain('PWA_CACHE_PREFIX')->not->toContain('APP_KEY')->not->toContain('sha1');
});
