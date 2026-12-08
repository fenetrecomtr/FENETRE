<?php

use App\Settings\GeneralSettings;

it('serves a valid dynamic site manifest built from settings', function () {
    $manifest = $this->get('/manifest.webmanifest')->assertOk()->json();

    expect($manifest)->toHaveKeys(['id', 'name', 'short_name', 'start_url', 'scope', 'display', 'theme_color', 'background_color', 'icons'])
        ->and($manifest['scope'])->toBe('/')
        ->and($manifest['start_url'])->toStartWith('/')
        ->and($manifest['display'])->toBeIn(['standalone', 'minimal-ui'])
        ->and($manifest['theme_color'])->toMatch('/^#[0-9a-fA-F]{6}$/')
        ->and(strlen($manifest['short_name']))->toBeLessThanOrEqual(12)
        ->and($manifest['name'])->toBe(app(GeneralSettings::class)->site_name);
});

it('lists the required icon sizes including a maskable icon, all reachable', function () {
    $icons = collect($this->get('/manifest.webmanifest')->json('icons'));

    expect($icons->pluck('sizes')->all())->toContain('192x192', '512x512')
        ->and($icons->pluck('purpose')->all())->toContain('maskable');

    foreach ($icons->whereIn('sizes', ['192x192', '512x512']) as $icon) {
        $this->get($icon['src'])->assertOk()->assertHeader('Content-Type', 'image/png');
    }
});

it('never exposes a hardcoded brand in the manifest', function () {
    $general = app(GeneralSettings::class);
    $general->site_name = 'Contoso Test Brand';
    $general->save();

    expect($this->get('/manifest.webmanifest')->json('name'))->toBe('Contoso Test Brand');
});
