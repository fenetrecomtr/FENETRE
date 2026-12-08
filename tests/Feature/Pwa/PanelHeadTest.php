<?php

use App\Models\User;
use App\Settings\PwaSettings;
use App\Support\Pwa\PwaSurface;

it('adds manifest, theme colors, platform metas and client config to the login page', function () {
    $html = $this->get(route('filament.admin.auth.login'))->assertOk()->getContent();

    expect($html)->toContain('rel="manifest"')
        ->toContain(route('pwa.admin.manifest', [], false))
        ->toContain('rel="apple-touch-icon"')
        ->toContain('id="pwa-config"')
        ->toContain('apple-mobile-web-app-capable')
        // Satır içi betik yok (CSP): çentik uyumu panel paketindeki istemci kodunda sağlanır.
        ->not->toContain("setAttribute('content', 'width=device-width");

    expect(file_get_contents(resource_path('js/panel/pwa.js')))->toContain('viewport-fit=cover');

    expect(substr_count($html, 'name="theme-color"'))->toBe(2);

    preg_match('/<script type="application\/json" id="pwa-config">(.*?)<\/script>/s', $html, $matches);
    $config = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);

    expect($config)->toMatchArray(['enabled' => true, 'surface' => 'admin', 'scope' => PwaSurface::panelPath()])
        ->and($config['messages'])->toHaveKeys(['update_ready', 'reload', 'offline', 'install']);
});

it('renders the panel head for signed-in users', function () {
    $this->actingAs(User::factory()->owner()->create());

    $this->get(PwaSurface::panelPath())->assertOk()->assertSee('rel="manifest"', false);
});

it('keeps icons but drops manifest and scripts when the admin app is disabled', function () {
    app(PwaSettings::class)->fill(['admin_enabled' => false])->save();

    $html = $this->get(route('filament.admin.auth.login'))->assertOk()->getContent();

    expect($html)->not->toContain('rel="manifest"')
        ->not->toContain('id="pwa-config"')
        ->toContain('rel="apple-touch-icon"')
        ->toContain('favicon-32.png');
});

it('emits iOS launch images only when enabled', function () {
    expect($this->get(route('filament.admin.auth.login'))->getContent())->not->toContain('apple-touch-startup-image');

    app(PwaSettings::class)->fill(['ios_splash_enabled' => true])->save();

    expect($this->get(route('filament.admin.auth.login'))->getContent())->toContain('apple-touch-startup-image');
});
