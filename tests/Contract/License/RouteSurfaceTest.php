<?php

use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Tests\Contract\ContractTestCase;

uses(ContractTestCase::class);

/*
| Sözleşme kapsamı C-20 / C-21: lisans API'sinin rota yüzeyi ve aktarım kuralları. Yüzey sözleşmedeki uçlarla BİREBİR
| aynıdır; başka lisans rotası, oturum/çerez katmanı ya da yönlendirme yoktur.
*/

/** @return list<LaravelRoute> */
function licenseRoutes(): array
{
    $prefix = config('licensing.route_prefix');

    return array_values(array_filter(
        Route::getRoutes()->getRoutes(),
        fn (LaravelRoute $route): bool => $route->uri() === $prefix || str_starts_with($route->uri(), $prefix.'/'),
    ));
}

it('exposes exactly the contract routes', function () {
    $prefix = config('licensing.route_prefix');
    $served = collect(licenseRoutes())
        ->reject(fn (LaravelRoute $route): bool => str_contains($route->uri(), '{endpoint}') || str_contains($route->uri(), '{unknown}'))
        ->map(fn (LaravelRoute $route): string => implode('|', array_diff($route->methods(), ['HEAD'])).' '.substr($route->uri(), strlen($prefix) + 1))
        ->sort()->values()->all();

    expect($served)->toBe([
        'GET update/package/{release}/{license}',
        'POST activate',
        'POST check',
        'POST module/request',
        'POST update/check',
        'POST update/download',
    ]);
});

it('keeps session, cookie and CSRF layers off every license route', function () {
    foreach (licenseRoutes() as $route) {
        $middleware = implode(' ', array_map(fn ($item) => is_string($item) ? $item : $item::class, $route->gatherMiddleware()));

        expect($middleware)->not->toContain('StartSession')->not->toContain('EncryptCookies')->not->toContain('VerifyCsrfToken')->not->toContain('AddQueuedCookiesToResponse');
    }

    $response = $this->callLicense('check', $this->bodyFor('check'));

    expect($response->headers->getCookies())->toBe([])->and($response->headers->has('Set-Cookie'))->toBeFalse();
});

it('never redirects and answers other methods with 405', function () {
    foreach (['activate', 'check', 'module/request', 'update/check', 'update/download'] as $endpoint) {
        $get = $this->getJson('/'.config('licensing.route_prefix').'/'.$endpoint);

        expect($get->getStatusCode())->toBe(405)->and($get->headers->has('Location'))->toBeFalse();

        foreach (['PUT', 'PATCH', 'DELETE'] as $method) {
            expect($this->json($method, '/'.config('licensing.route_prefix').'/'.$endpoint)->getStatusCode())->toBe(405);
        }
    }

    // `Accept` başlığı olmasa da cevap JSON'dur ve yönlendirme dönmez.
    $response = $this->call('POST', '/'.config('licensing.route_prefix').'/check', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($this->bodyFor('check')));

    expect($response->getStatusCode())->toBe(200)->and($response->headers->get('Content-Type'))->toContain('application/json');
});

it('has no module listing route and derives the base path from the configuration', function () {
    $this->getJson('/'.config('licensing.route_prefix').'/modules')->assertNotFound();

    // Rotalar uygulama açılırken kaydedilir; ön ekin koda sabitlenmediği, kayıt noktasının yapılandırmadan okumasıyla kanıtlanır.
    expect(licenseRoutes())->not->toBeEmpty()
        ->and(file_get_contents(base_path('bootstrap/app.php')))->toContain("->prefix(config('licensing.route_prefix'))->group(base_path('routes/license.php'))");
});
