<?php

use App\Settings\GeneralSettings;
use App\Settings\PwaSettings;
use App\Support\Pwa\PwaSurface;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

function adminManifest(): array
{
    return test()->get(route('pwa.admin.manifest'))->assertOk()->json();
}

it('serves a valid installable admin manifest', function () {
    $response = $this->get(route('pwa.admin.manifest'))->assertOk();

    expect($response->headers->get('Content-Type'))->toStartWith('application/manifest+json');

    $manifest = $response->json();
    $panel = PwaSurface::panelPath();

    expect($manifest)->toHaveKeys(['id', 'name', 'short_name', 'start_url', 'scope', 'display', 'icons', 'theme_color', 'background_color', 'lang'])
        ->and($manifest['id'])->toBe($panel)
        ->and($manifest['scope'])->toBe($panel)
        ->and($manifest['start_url'])->toStartWith($panel)
        ->and($manifest['display'])->toBe('standalone')
        ->and($manifest['prefer_related_applications'])->toBeFalse()
        ->and($manifest['display_override'])->not->toContain('window-controls-overlay');

    $icons = collect($manifest['icons']);

    foreach ([192, 512] as $size) {
        expect($icons->contains(fn ($icon) => $icon['sizes'] === "{$size}x{$size}" && $icon['purpose'] === 'any'))->toBeTrue()
            ->and($icons->contains(fn ($icon) => $icon['sizes'] === "{$size}x{$size}" && $icon['purpose'] === 'maskable'))->toBeTrue();
    }

    // "any maskable" birleşik amaç yasaktır (kırpma ikonu bozar).
    expect($icons->pluck('purpose')->all())->each->not->toContain(' ');
});

it('keeps the start url inside the scope and the short name within 12 characters', function () {
    app(PwaSettings::class)->fill(['short_name' => 'A very long short name'])->save();

    $manifest = adminManifest();

    expect(mb_strlen($manifest['short_name']))->toBeLessThanOrEqual(12)
        ->and(str_starts_with($manifest['start_url'], $manifest['scope']))->toBeTrue();
});

it('takes brand, language and colors from the settings', function () {
    app(GeneralSettings::class)->fill(['site_name' => 'Acme Portal', 'brand_name' => 'Acme'])->save();
    config(['locales.default' => 'de']);
    app(PwaSettings::class)->fill(['theme_color' => '#112233', 'background_color' => '#eeeeee', 'description' => 'Kurze Beschreibung'])->save();

    $manifest = adminManifest();

    expect($manifest['name'])->toBe('Acme Portal Verwaltung')
        ->and($manifest['short_name'])->toBe('Acme')
        ->and($manifest['lang'])->toBe('de')
        ->and($manifest['theme_color'])->toBe('#112233')
        ->and($manifest['background_color'])->toBe('#eeeeee')
        ->and($manifest['description'])->toBe('Kurze Beschreibung');
});

it('adds window controls overlay only when enabled', function () {
    app(PwaSettings::class)->fill(['window_controls_overlay' => true])->save();

    expect(adminManifest()['display_override'][0])->toBe('window-controls-overlay');
});

it('lists shortcuts from the catalog with relative urls and the 96px icon', function () {
    app(PwaSettings::class)->fill(['shortcuts' => ['customers', 'unknown', 'plans']])->save();

    $shortcuts = adminManifest()['shortcuts'];

    expect($shortcuts)->toHaveCount(2)
        ->and($shortcuts[0]['url'])->toStartWith(PwaSurface::panelPath())->toContain('source=shortcut')
        ->and($shortcuts[0]['icons'][0]['sizes'])->toBe('96x96');
});

it('returns 404 for a disabled surface', function () {
    app(PwaSettings::class)->fill(['admin_enabled' => false])->save();

    $this->get(route('pwa.admin.manifest'))->assertNotFound();
    $this->get(route('pwa.site.manifest'))->assertOk();
});

it('serves the site manifest at the root scope without launch handler', function () {
    $manifest = $this->get(route('pwa.site.manifest'))->assertOk()->json();

    expect($manifest['scope'])->toBe('/')
        ->and($manifest['id'])->toBe('/')
        ->and($manifest)->not->toHaveKeys(['launch_handler', 'shortcuts']);
});

it('is sessionless, cookieless and honours conditional requests', function () {
    $first = $this->get(route('pwa.admin.manifest'))->assertOk();
    $etag = $first->headers->get('ETag');

    expect($first->headers->getCookies())->toBeEmpty()
        ->and($first->headers->get('Cache-Control'))->toContain('public')
        // Oturum ara katmanı hiç çalışmaz: manifest önbelleğe alınabilir ve çerezsizdir.
        ->and(app('router')->gatherRouteMiddleware(Route::getRoutes()->getByName('pwa.admin.manifest')))->not->toContain(StartSession::class);

    $this->get(route('pwa.admin.manifest'), ['If-None-Match' => $etag])->assertStatus(304);
});

it('omits empty members', function () {
    $manifest = adminManifest();

    expect($manifest)->not->toHaveKeys(['description', 'screenshots']);
});
