<?php

use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Enums\Cms\RedirectStatus;
use App\Models\Cms\NotFoundHit;
use App\Models\Cms\Redirect;
use App\Site\Routing\RedirectHitCounter;
use App\Site\Routing\RouteOutcome;
use App\Site\Routing\RouteResolver;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Cms\CmsFixtures;

beforeEach(function () {
    Cache::flush();
    $this->resolver = app(RouteResolver::class);
});

it('finds published content by language and path, normalizing the input', function () {
    $page = CmsFixtures::page(PageKind::Pricing, ['tr' => 'fiyatlandirma', 'de' => 'preise']);

    $found = $this->resolver->resolve('de', '/Preise/');

    expect($found->outcome)->toBe(RouteOutcome::Found)
        ->and($found->routableType)->toBe('cms_page')
        ->and($found->routableId)->toBe($page->getKey())
        ->and($this->resolver->resolve('en', 'preise')->outcome)->toBe(RouteOutcome::NotFound)
        ->and($this->resolver->resolve('tr', 'preise')->outcome)->toBe(RouteOutcome::NotFound);
});

it('resolves the language root to the home page', function () {
    $home = CmsFixtures::page(PageKind::Home, ['tr' => 'ana-sayfa']);

    expect($this->resolver->resolve('tr', '')->routableId)->toBe($home->getKey());
});

it('answers an old slug with a 301 to the current path', function () {
    $page = CmsFixtures::page(PageKind::About, ['tr' => 'hakkimizda']);
    $page->translationFor('tr')->update(['slug' => 'biz-kimiz']);

    $resolution = $this->resolver->resolve('tr', 'hakkimizda');

    expect($resolution->outcome)->toBe(RouteOutcome::Redirect)
        ->and($resolution->target)->toBe('/biz-kimiz/')
        ->and($resolution->status)->toBe(301);
});

it('answers 404 for unpublished and 410 for archived content', function () {
    $draft = CmsFixtures::page(PageKind::Standard, ['tr' => 'taslak']);
    $archived = CmsFixtures::page(PageKind::About, ['tr' => 'arsiv']);

    $draft->translationFor('tr')->update(['status' => PublishStatus::Draft]);
    $archived->translationFor('tr')->update(['status' => PublishStatus::Archived]);

    expect($this->resolver->resolve('tr', 'taslak')->outcome)->toBe(RouteOutcome::NotFound)
        ->and($this->resolver->resolve('tr', 'arsiv')->outcome)->toBe(RouteOutcome::Gone);
});

it('lets manual redirects win, preferring the language specific rule', function () {
    CmsFixtures::page(PageKind::About, ['tr' => 'hakkimizda']);
    Redirect::factory()->create(['locale_scope' => '*', 'from_path' => 'hakkimizda', 'to_url' => '/tr/genel']);
    Redirect::factory()->create(['locale_scope' => 'tr', 'from_path' => 'hakkimizda', 'to_url' => '/tr/ozel', 'status_code' => RedirectStatus::Found]);

    $tr = $this->resolver->resolve('tr', 'hakkimizda');
    $de = $this->resolver->resolve('de', 'hakkimizda');

    expect($tr->target)->toBe('/tr/ozel')->and($tr->status)->toBe(302)
        ->and($de->target)->toBe('/tr/genel')->and($de->status)->toBe(301);
});

it('answers 410 for a gone redirect and ignores inactive rules', function () {
    Redirect::factory()->create(['from_path' => 'kaldirildi', 'status_code' => RedirectStatus::Gone, 'to_url' => null]);
    Redirect::factory()->create(['from_path' => 'pasif', 'is_active' => false]);

    expect($this->resolver->resolve('tr', 'kaldirildi')->outcome)->toBe(RouteOutcome::Gone)
        ->and($this->resolver->resolve('tr', 'pasif')->outcome)->toBe(RouteOutcome::NotFound);
});

it('recomputes cached resolutions when content changes', function () {
    $page = CmsFixtures::page(PageKind::About, ['tr' => 'hakkimizda']);
    expect($this->resolver->resolve('tr', 'hakkimizda')->outcome)->toBe(RouteOutcome::Found);

    $page->translationFor('tr')->update(['status' => PublishStatus::Draft]);

    expect($this->resolver->resolve('tr', 'hakkimizda')->outcome)->toBe(RouteOutcome::NotFound);
});

it('normalizes the redirect source path and validates targets', function () {
    $redirect = Redirect::factory()->create(['from_path' => '/Eski/Yol/?x=1', 'to_url' => '/tr/yeni']);

    expect($redirect->from_path)->toBe('eski/yol');

    foreach (['javascript:alert(1)', '//evil.test/x', 'https://evil.test/x', '', 'ftp://x.test'] as $target) {
        expect(fn () => Redirect::factory()->create(['to_url' => $target]))->toThrow(InvalidArgumentException::class);
    }

    expect(fn () => Redirect::factory()->create(['locale_scope' => '*', 'from_path' => 'a', 'to_url' => '/a']))->toThrow(InvalidArgumentException::class);
});

it('accepts external redirect targets only for allowed hosts', function () {
    config(['site.redirect_allowed_hosts' => ['partner.example.test']]);

    expect(Redirect::factory()->create(['to_url' => 'https://partner.example.test/x'])->exists)->toBeTrue()
        ->and(fn () => Redirect::factory()->create(['to_url' => 'https://other.example.test/x']))->toThrow(InvalidArgumentException::class);
});

it('counts redirect hits straight in the database and stamps the last hit', function () {
    $redirect = Redirect::factory()->create();
    $counter = app(RedirectHitCounter::class);

    $counter->hit($redirect->getKey());
    $counter->hit($redirect->getKey());

    expect($redirect->refresh()->hits)->toBe(2)->and($redirect->last_hit_at)->not->toBeNull();
});

it('counts missing paths', function () {

    NotFoundHit::record('tr', 'yok/sayfa', 'https://x.test');
    NotFoundHit::record('tr', 'yok/sayfa');

    expect(NotFoundHit::query()->where('path', 'yok/sayfa')->value('hits'))->toBe(2);
});
