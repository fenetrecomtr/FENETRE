<?php

/** Faturalama katmanının mekanik kuralları: para float olmaz, `env()` yalnızca config'de, finans modeli silinmez. */
arch('billing code never casts money to float')
    ->expect(['App\Services\Billing', 'App\Models\Billing'])
    ->not->toUse(['floatval', 'doubleval']);

arch('billing code never reads the environment directly')
    ->expect(['App\Services\Billing', 'App\Models\Billing', 'App\Policies', 'App\Providers\BillingServiceProvider'])
    ->not->toUse(['env', 'dd', 'dump', 'var_dump', 'ray']);

arch('billing enums are backed enums')
    ->expect('App\Enums\Billing')
    ->toBeEnums()->ignoring('App\Enums\Billing\Concerns');

arch('billing services do not depend on the HTTP layer')
    ->expect('App\Services\Billing')
    ->not->toUse(['Illuminate\Http\Request', 'Illuminate\Support\Facades\Request'])
    // Sağlayıcı bağdaştırıcıları webhook gövdesini HTTP sınırında alır; iş mantığı katmanları HTTP'ye bağlanmaz.
    ->ignoring(['App\Services\Billing\ExchangeRates', 'App\Services\Billing\Gateways']);

arch('billing models extend Eloquent models')
    ->expect('App\Models\Billing')
    ->toExtend('Illuminate\Database\Eloquent\Model')
    ->ignoring(['App\Models\Billing\Concerns', 'App\Models\Billing\Exceptions']);

it('does not cast to float anywhere in the billing sources', function () {
    $offenders = [];

    foreach (['app/Services/Billing', 'app/Models/Billing'] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path($dir))) as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.php') && preg_match('/\(\s*(float|double)\s*\)|\bfloat\s+\$|:\s*\??float\b|\bfloat\s*\|/', file_get_contents($file->getPathname()))) {
                $offenders[] = $file->getPathname();
            }
        }
    }

    expect($offenders)->toBe([]);
});
