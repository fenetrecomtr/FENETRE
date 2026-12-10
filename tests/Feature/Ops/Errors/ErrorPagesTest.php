<?php

use App\Enums\Cms\PageKind;
use App\Enums\Cms\RedirectStatus;
use App\Http\Middleware\RequestId;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\Redirect;
use App\Site\Errors\ErrorPage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Site\SiteFixtures;

/*
| Hata sayfaları: site bağlamında tam site düzeni (menü, arama, ana bölümler), diğer bağlamlarda sade düzen; her ikisinde
| noindex, satır içi stil/betik yok, beş dilde metin.
*/

/** Çalıştırılabilir satır içi betik (veri blokları `application/json` sayılmaz) ve `style=` niteliği içeriyor mu? */
function hasInlineCode(string $html): bool
{
    return str_contains($html, ' style="')
        || str_contains($html, '<style')
        || preg_match('#<script(?![^>]*\bsrc=)(?![^>]*type="application/json")[^>]*>#i', $html) === 1;
}

beforeEach(function () {
    config(['app.debug' => false]);
    SiteFixtures::everywhere(PageKind::Home, '');
    SiteFixtures::everywhere(PageKind::Contact, 'contact');
});

it('renders the 500 page in the plain layout with the request reference and no exception detail', function () {
    Route::get('/__boom', fn () => throw new RuntimeException('secret-detail-xyz'))->middleware('web');

    $response = $this->withHeaders([RequestId::HEADER => 'req-ref-12345'])->get('/__boom');
    $html = $response->getContent();

    $response->assertStatus(500)->assertSee('req-ref-12345')->assertSee(__('ops_errors.500.title'))->assertDontSee('secret-detail-xyz');
    expect($response->headers->get(RequestId::HEADER))->toBe('req-ref-12345')
        ->and($html)->toContain('/errors/errors.css')->toContain('name="robots" content="noindex, nofollow"')
        ->and($html)->not->toContain('ui-header')
        ->and(hasInlineCode($html))->toBeFalse();
});

it('renders every error view in every supported language in the plain layout', function (int $status) {
    foreach (array_keys(config('locales.supported')) as $locale) {
        app()->setLocale($locale);
        $html = view('errors.'.$status)->render();

        expect($html)->toContain(__('ops_errors.'.$status.'.title'))->toContain('<h1>')
            ->toContain('lang="'.$locale.'"')->toContain('noindex')
            ->and(hasInlineCode($html))->toBeFalse();
    }
})->with([403, 404, 410, 419, 429, 500, 503]);

it('falls back to the generic 4xx and 5xx copy for statuses without a page of their own', function () {
    Route::get('/__teapot', fn () => abort(418))->middleware('web');
    Route::get('/__gateway', fn () => abort(502))->middleware('web');

    $this->get('/__teapot')->assertStatus(418)->assertSee(__('ops_errors.4xx.title'))->assertSee('418');
    $this->get('/__gateway')->assertStatus(502)->assertSee(__('ops_errors.5xx.title'))->assertSee('502');

    expect(ErrorPage::copyKey(404))->toBe('404')->and(ErrorPage::copyKey(451))->toBe('4xx')->and(ErrorPage::copyKey(504))->toBe('5xx');
});

it('keeps panel, API and technical paths on the plain layout even though the page catcher answers them', function (string $path) {
    $response = $this->get($path)->assertNotFound();

    expect($response->getContent())->toContain('/errors/errors.css')->not->toContain('ui-header');
})->with(['/admin/no-such-page', '/livewire/nothing', '/build/assets/missing.js']);

it('answers a missing file-like site path with the full site layout and a search form', function () {
    $response = $this->get('/missing-picture.png');
    $html = $response->getContent();

    $response->assertNotFound();
    expect($html)->toContain(__('ops_errors.404.title'))->toContain('ui-header')->toContain('ui-footer')
        ->toContain('name="q"')->toContain('role="search"')->toContain('sys-error')
        ->toContain('name="robots" content="noindex, nofollow"')
        ->and(hasInlineCode($html))->toBeFalse();
});

it('shows the translated 404 copy, the search form and the main sections in every language', function () {
    foreach (array_keys(config('locales.supported')) as $locale) {
        $path = $locale === config('locales.default') ? '/no-such-page/' : "/{$locale}/no-such-page/";
        $response = $this->get($path)->assertNotFound();
        $html = $response->getContent();

        expect($html)->toContain('lang="'.$locale.'"')
            ->toContain(e(__('ops_errors.404.title', [], $locale)))
            ->toContain(e(__('site_system_surfaces.errors.search_title', [], $locale)))
            ->toContain(e(__('site_system_surfaces.errors.home', [], $locale)))
            ->and(hasInlineCode($html))->toBeFalse();
    }
});

it('links the home action to the language root', function () {
    expect($this->get('/no-such-page/')->getContent())->toContain('href="/"');

    $html = $this->get('/en/no-such-page/')->getContent();

    expect($html)->toContain('href="/en/"')->toContain(e(__('site_system_surfaces.errors.home', [], 'en')));
});

it('lists menu sections as recovery links when the header menu has entries', function () {
    $html = $this->get('/no-such-page/')->getContent();

    expect($html)->toContain('id="sys-error-sections"');
});

it('takes the 404 copy from the published CMS page when the panel provides one', function () {
    $page = SiteFixtures::page(PageKind::NotFound, ['tr' => 'bulunamadi', 'en' => 'not-found-page'], title: 'Panelden Gelen Başlık');
    PageTranslation::query()->where('page_id', $page->getKey())->where('locale', 'tr')->update(['summary' => 'Panelden gelen açıklama metni.']);

    $html = $this->get('/no-such-page/')->assertNotFound()->getContent();

    expect($html)->toContain('Panelden Gelen Başlık')->toContain('Panelden gelen açıklama metni.')
        ->not->toContain(__('ops_errors.404.title'));
});

it('uses the language file copy for the 404 page when the CMS page has no translation in the language', function () {
    SiteFixtures::page(PageKind::NotFound, ['tr' => 'bulunamadi'], title: 'Sadece Türkçe Başlık');

    $this->get('/de/no-such-page/')->assertNotFound()->assertSee(__('ops_errors.404.title', [], 'de'))->assertDontSee('Sadece Türkçe Başlık');
});

it('answers a removed address with its own 410 message and keeps the status code', function () {
    Redirect::factory()->create(['from_path' => 'removed-offer', 'status_code' => RedirectStatus::Gone, 'to_url' => null]);

    $response = $this->get('/removed-offer/');
    $html = $response->getContent();

    $response->assertStatus(410);
    expect($html)->toContain(__('ops_errors.410.title'))->toContain('name="q"')->toContain('name="robots" content="noindex, nofollow"')
        ->not->toContain(__('ops_errors.404.title'));
});

it('offers a retry link only for transient statuses on GET requests', function () {
    Route::get('/__slow', fn () => abort(429))->name('site.__slow')->middleware('web');
    Route::post('/__slow', fn () => abort(429))->name('site.__slow.post')->middleware('web');

    $get = $this->get('/__slow?x=1')->assertStatus(429);

    expect($get->getContent())->toContain(e(url('/__slow?x=1')))->toContain(__('site_system_surfaces.errors.retry'));

    $post = $this->post('/__slow')->assertStatus(429);

    expect($post->getContent())->not->toContain(__('site_system_surfaces.errors.retry'));
    expect($this->get('/no-such-page/')->getContent())->not->toContain(__('site_system_surfaces.errors.retry'));
});

it('falls back to the plain layout instead of failing when the site shell cannot be built', function () {
    DB::beforeExecuting(function (string $query): void {
        if (str_contains($query, 'cms_menus')) {
            throw new RuntimeException('catalog offline');
        }
    });

    $response = $this->get('/no-such-page/')->assertNotFound();

    expect($response->getContent())->toContain('/errors/errors.css')->toContain(__('ops_errors.404.title'));
});

it('has the same error copy keys in every language', function () {
    foreach (array_keys(config('locales.supported')) as $locale) {
        $copy = require base_path("lang/{$locale}/ops_errors.php");
        $surfaces = require base_path("lang/{$locale}/site_system_surfaces.php");

        expect(array_keys($copy))->toBe(['reference', 403, 404, 410, 419, 429, 500, 503, '4xx', '5xx'])
            ->and(array_keys($surfaces['errors']))->toBe(['status_label', 'home', 'retry', 'search_title', 'search_label', 'search_placeholder', 'search_submit', 'sections_title', 'sections_hint']);
    }
});

it('renders errors that fall before locale resolution in the language of the url prefix', function () {
    $this->delete('/de/')->assertStatus(405)->assertSee('lang="de"', false);
    $this->delete('/fr/')->assertStatus(405)->assertSee('lang="fr"', false);
    // Test işlemi istekler arasında uygulama dilini taşır; gerçek istekte her işlem kendi dilini kurar.
    app()->setLocale(config('locales.default'));
    $this->delete('/')->assertStatus(405)->assertSee('lang="tr"', false);
});
