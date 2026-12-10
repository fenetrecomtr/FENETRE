<?php

use App\Http\Controllers\DesignSystem\StyleguideController;
use App\Support\DesignSystem\TokenCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\Architecture\LangCatalog;

/*
| Stil rehberi (/_design): yalnız hata ayıklama açıkken ya da yerel ortamda kayıtlıdır; üretimde 404 verir.
| Rota dosyası her testte temiz bir rota koleksiyonuna, belirtilen ortam koşuluyla yeniden yüklenir.
*/

// Üretim ortamıyla yapılan istek güvenilir Host kalıplarını süreç genelinde (statik) bırakır; sonraki testlere taşınmaz.
afterEach(fn () => Request::setTrustedHosts([]));

it('serves the index and every page with 200, noindex and no cookie when debug is on', function () {
    loadStyleguideRoutes(debug: true, environment: 'production');

    foreach ([null, ...array_keys(StyleguideController::PAGES)] as $page) {
        $response = $this->get('/_design'.($page === null ? '' : '/'.$page))->assertOk();

        expect($response->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow')
            ->and((string) $response->headers->get('Cache-Control'))->toContain('no-store')
            ->and($response->headers->getCookies())->toBe([]);

        $response->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }
});

it('shows resolved token values on the tokens page, not the alias expressions', function () {
    loadStyleguideRoutes(debug: true, environment: 'local');
    $tokens = app(TokenCatalog::class);

    $this->get('/_design/tokens')->assertOk()
        ->assertSee($tokens->color('color-primary'))
        ->assertSee($tokens->color('color-secondary-hover'))
        ->assertSee($tokens->color('color-info-soft'))
        ->assertDontSee('var(--brand-');
});

it('serves the pages in the local environment even when debug is off', function () {
    loadStyleguideRoutes(debug: false, environment: 'local');

    $this->get('/_design')->assertOk();
    $this->get('/_design/tokens')->assertOk();
});

it('registers no route and answers 404 in production', function () {
    loadStyleguideRoutes(debug: false, environment: 'production');

    expect(Route::has('design-system.index'))->toBeFalse()
        ->and(Route::has('design-system.show'))->toBeFalse();

    foreach (['', '/tokens', '/components', '/components/button', '/guidelines', '/preview/product', '/media/list.svg', '/fixtures/long-words'] as $path) {
        $this->get('/_design'.$path)->assertNotFound();
    }
});

it('answers 404 for an unknown page', function () {
    loadStyleguideRoutes(debug: true, environment: 'local');

    $this->get('/_design/does-not-exist')->assertNotFound();
});

it('renders catalog content in the HTML itself, without JS', function (string $page, array $markers) {
    loadStyleguideRoutes(debug: true, environment: 'local');

    $response = $this->get('/_design/'.$page)->assertOk();

    foreach ($markers as $marker) {
        $response->assertSee($marker, false);
    }
})->with([
    'tokens' => ['tokens', ['sg-swatch', 'bg-primary', 'text-2xl', 'h-control-md', 'duration-fast']],
    'primitives' => ['primitives', ['ui-button', 'ui-badge', 'ui-chip', 'ui-field', 'ui-input', 'ui-avatar', 'ui-skeleton']],
    'data' => ['data', ['ui-card', 'ui-table', 'ui-stat', 'ui-accordion', 'ui-tabs', 'ui-pagination', 'ui-timeline', 'ui-code']],
    'navigation' => ['navigation', ['ui-header', 'ui-mega', 'ui-sidebar', 'ui-tabbar', 'ui-breadcrumb', 'ui-footer', 'ui-lang-chip']],
    'overlays' => ['overlays', ['ui-dialog', 'ui-sheet', 'ui-popover', 'ui-tooltip', 'ui-toast', 'ui-command']],
    'layout' => ['layout', ['ui-container', 'ui-page-body', 'ui-measure', 'ui-stack', 'ui-form-grid', 'ui-inline-form', 'ui-split', 'ui-captcha', 'ui-post-meta', 'ui-field-error']],
    'sections' => ['sections', ['ui-section-hero-manifesto', 'ui-section-pricing-compare', 'ui-section-blog-feed', 'ui-section-logo-wall-marquee']],
    'scale' => ['scale', ['data-sg-probe', 'data-sg-expect-rem="', 'data-sg-min-rem=']],
]);

it('shows every section component of the gallery', function () {
    loadStyleguideRoutes(debug: true, environment: 'local');

    $html = $this->get('/_design/sections')->assertOk()->getContent();

    $files = glob(resource_path('views/components/ui/section/*.blade.php')) ?: [];

    // Dizin taşınırsa döngü sessizce boşa dönmesin.
    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        expect($html)->toContain('ui-section-'.basename($file, '.blade.php'));
    }
});

it('switches the interface language with the lang query and keeps it in links', function (string $locale) {
    loadStyleguideRoutes(debug: true, environment: 'local');

    $response = $this->get('/_design/tokens?lang='.$locale)->assertOk();

    $response->assertSee(__('ds_styleguide.title', locale: $locale))
        ->assertSee('lang='.$locale, false)
        ->assertSee('<html lang="'.$locale.'"', false);
})->with(LangCatalog::REQUIRED);

it('ignores an unsupported language and falls back to the default', function () {
    loadStyleguideRoutes(debug: true, environment: 'local');

    $this->get('/_design?lang=xx')->assertOk()->assertDontSee('lang=xx', false);
});
