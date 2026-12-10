<?php

/** Lisans sunucusu kodu ERP'ye ve markaya/alan adına bağlı olmamalıdır. */
$licensingFiles = fn (): array => collect([
    base_path('app/Services/Licensing'),
    base_path('app/Http/Controllers/Api/License'),
    base_path('app/Http/Requests/License'),
    base_path('app/Http/Resources/License'),
    base_path('app/Enums/Licensing'),
    base_path('app/Policies'),
    base_path('app/Models'),
    base_path('app/Filament'),
    base_path('database/migrations'),
    base_path('config/licensing.php'),
    base_path('routes/license.php'),
])->flatMap(fn (string $path) => is_dir($path) ? collect(File::allFiles($path))->map->getPathname() : [$path])
    ->filter(fn (string $path) => str_ends_with($path, '.php'))
    ->filter(fn (string $path) => str_contains($path, 'icens') || str_contains($path, 'Policies/License'))
    ->values()->all();

it('has no dependency on the ERP code base', function () use ($licensingFiles) {
    foreach ($licensingFiles() as $file) {
        $source = file_get_contents($file);

        expect($source)->not->toContain('Modules\\Core')->not->toContain('/fenetre/fenetre/')->not->toContain('Desktop/fenetre');
    }
});

it('hardcodes no brand or domain literals in the licensing code', function () use ($licensingFiles) {
    foreach ($licensingFiles() as $file) {
        expect(file_get_contents($file))->not->toMatch('/fenetre|\.com\.tr|\.test\b(?!\W*[\'"])/i')
            ->and(file_get_contents($file))->not->toMatch('/https?:\/\/(?!\\{)[a-z0-9.-]+\.(com|net|org|tr)\b/i');
    }
});

it('does not require the ERP in composer', function () {
    expect(file_get_contents(base_path('composer.json')))->not->toContain('"fenetre/')->not->toContain('../fenetre');
});

it('never writes private key material to a tracked or served location', function () {
    foreach (['storage', 'public', 'bootstrap/cache'] as $directory) {
        foreach (File::allFiles(base_path($directory)) as $file) {
            if ($file->getSize() < 5_000_000 && ! str_contains($file->getPathname(), '/framework/')) {
                expect(file_get_contents($file->getPathname()))->not->toContain('BEGIN PRIVATE KEY')->not->toContain('BEGIN RSA PRIVATE KEY')->not->toContain('BEGIN ENCRYPTED PRIVATE KEY');
            }
        }
    }
});

// Faturalama planı (§ lisans bağlantısı) yetki kaynağı kolonlarını lisans tablolarına ekler; çözümleyici bunlara bakmaz.
it('keeps the licensing tables free of billing foreign keys except the planned source columns', function () {
    $plannedLinks = [
        'license_modules.subscription_item_id' => 'subscription_items',
        'license_modules.order_item_id' => 'order_items',
        'license_module_requests.order_id' => 'orders',
    ];
    $billingTables = ['orders', 'order_items', 'subscriptions', 'subscription_items', 'payments', 'invoices'];
    $unplanned = [];

    foreach (['licenses', 'license_modules', 'license_activations', 'license_module_requests', 'license_releases', 'license_signing_keys', 'license_check_logs'] as $table) {
        if (! Schema::hasTable($table)) {
            continue;
        }

        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            $link = $table.'.'.implode(',', $foreignKey['columns']);

            if (in_array($foreignKey['foreign_table'], $billingTables, true) && ($plannedLinks[$link] ?? null) !== $foreignKey['foreign_table']) {
                $unplanned[] = $link.' -> '.$foreignKey['foreign_table'];
            }
        }
    }

    expect($unplanned)->toBe([])
        ->and(Schema::hasColumn('license_modules', 'source'))->toBeTrue()
        ->and(Schema::hasColumn('license_modules', 'subscription_item_id'))->toBeTrue()
        ->and(Schema::hasColumn('license_modules', 'order_item_id'))->toBeTrue()
        ->and(Schema::hasColumn('license_module_requests', 'order_id'))->toBeTrue()
        ->and(Schema::hasColumn('licenses', 'source'))->toBeTrue();
});
