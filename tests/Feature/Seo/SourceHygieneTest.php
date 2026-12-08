<?php

// Marka, alan adı ve e-posta kodda sabitlenmez; SEO/GEO katmanı değerleri ayarlardan alır.
it('contains no hardcoded brand, domain or contact values in the seo layer', function () {
    $files = collect([
        ...glob(app_path('Support/Seo/{,*/,*/*/}*.php'), GLOB_BRACE),
        ...glob(app_path('Http/Controllers/Seo/*.php')),
        app_path('Settings/SeoSettings.php'),
        app_path('Filament/Pages/ManageSeoSettings.php'),
        app_path('Filament/Pages/ManageGeoFiles.php'),
        app_path('Models/SeoTextFile.php'),
        base_path('config/seo.php'),
        base_path('routes/seo.php'),
        ...glob(base_path('database/settings/2026_12_04_3*.php')),
        ...glob(base_path('database/migrations/2026_12_04_3*.php')),
        ...glob(resource_path('views/seo/*.php')),
        ...glob(lang_path('*/seo.php')),
    ])->unique();

    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        expect(file_get_contents($file))->not->toMatch('/fenetre|\.com\.tr/i', $file);
    }
});
