<?php

use App\Settings\GeneralSettings;
use App\Support\DesignSystem\TokenCatalog;

it('serves a standalone offline page with all five languages', function () {
    app(GeneralSettings::class)->fill(['site_name' => 'Acme Portal'])->save();

    $response = $this->get(route('pwa.offline'))->assertOk();
    $html = $response->getContent();

    expect($response->headers->get('X-Robots-Tag'))->toBe('noindex')
        ->and($response->headers->getCookies())->toBeEmpty()
        ->and($html)->toContain('name="robots" content="noindex, nofollow"')
        ->toContain('Acme Portal')
        ->not->toMatch('/<link[^>]+rel="stylesheet"/')
        ->not->toMatch('/<script[^>]+src=/');

    foreach (array_keys(config('locales.supported')) as $locale) {
        expect($html)->toContain('lang="'.$locale.'"');
    }

    // Varsayılan dil görünür, diğerleri gizli; JS'siz yeniden deneme bağlantısı vardır.
    expect($html)->toContain('Bağlantı Yok')->toContain('href=""');
});

// Başlık ve gövde aynı bölümden seçilir: her dilin bölümü kendi başlığını taşır ve betik ikisini birlikte günceller.
it('keeps the document title in step with the visible language section', function () {
    $html = $this->get(route('pwa.offline'))->assertOk()->getContent();

    foreach (array_keys(config('locales.supported')) as $locale) {
        expect($html)->toMatch('/<section lang="'.$locale.'" data-locale="'.$locale.'" data-title="[^"]+ - [^"]*"/');
    }

    expect($html)->toContain('document.title = section.dataset.title');
});

// Sharp teması kare köşelidir; çevrimdışı sayfanın bağımsız CSS'i de aynı kuralı izler.
it('draws the retry button with square corners', function () {
    $html = $this->get(route('pwa.offline'))->assertOk()->getContent();

    expect($html)->toMatch('/\.retry \{[^}]*border-radius: 0;/');
});

// Bağımsız yüzey metin renklerini ve yazı tipini tasarım sistemi token'ından derler (sabit onaltılık değer yazılmaz).
it('derives its text colors and font from the design system tokens', function () {
    $tokens = app(TokenCatalog::class);
    $html = $this->get(route('pwa.offline'))->assertOk()->getContent();

    expect($html)->toContain('--text: '.$tokens->color('color-foreground'))
        ->toContain('--muted: '.$tokens->color('color-muted-foreground'))
        ->toContain(trim((string) $tokens->value('font-sans')));
});
