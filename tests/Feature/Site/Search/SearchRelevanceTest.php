<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\SiteSearchDocument;
use App\Site\Search\SiteSearch;
use Tests\Feature\Site\Search\SearchFixtures;

/** Sorgunun sonuç adreslerini sıralı döndürür (gerçek arama hizmeti, tüm türler). */
function resultLinks(string $query, string $locale): array
{
    $groups = app(SiteSearch::class)->search($query, $locale)->groups;

    return collect($groups)->flatten()->map(fn ($hit): string => $hit->urlPath)->values()->all();
}

it('finds Turkish content through inflected forms of the query word', function () {
    SearchFixtures::page('tr', 'fiyatlar', 'Fiyatlarımız ve Paketler', 'Tüm modüllerin aylık ve yıllık fiyatları.');
    SearchFixtures::page('tr', 'hakkimizda', 'Hakkımızda', 'Biz bir yazılım ekibiyiz.');
    SearchFixtures::index();

    foreach (['fiyat', 'FİYATLAR', 'fiyatlarımız', 'modüller'] as $query) {
        expect(resultLinks($query, 'tr'))->toBe(['/fiyatlar/']);
    }
});

it('matches German and French queries regardless of accents and case', function () {
    SearchFixtures::page('de', 'groesse', 'Größe und Übersicht', 'Alle Tarife auf einen Blick.');
    SearchFixtures::page('fr', 'equipe', 'Notre équipe à Genève', 'Café et réunions chaque matin.');
    SearchFixtures::index();

    foreach (['grosse', 'GRÖSSE', 'ubersicht', 'Übersicht'] as $query) {
        expect(resultLinks($query, 'de'))->toBe(['/de/groesse/']);
    }

    foreach (['equipe', 'ÉQUIPE', 'geneve', 'cafe'] as $query) {
        expect(resultLinks($query, 'fr'))->toBe(['/fr/equipe/']);
    }
});

it('ranks title matches above body matches and keeps languages apart', function () {
    SearchFixtures::page('en', 'body-only', 'Company', 'We explain our invoice process in detail.');
    SearchFixtures::page('en', 'in-title', 'Invoice Guide', 'How billing works.');
    SearchFixtures::page('tr', 'fatura', 'Invoice rehberi', 'Türkçe sayfa.');
    SearchFixtures::index();

    $links = resultLinks('invoice', 'en');

    expect($links)->toBe(['/en/in-title/', '/en/body-only/']);
});

it('prefers documents containing every query word over partial matches', function () {
    SearchFixtures::page('en', 'both', 'Stock and Invoice', 'Everything together.');
    SearchFixtures::page('en', 'one', 'Stock only', 'Warehouse notes.');
    SearchFixtures::index();

    expect(resultLinks('stock invoice', 'en'))->toBe(['/en/both/']);
});

it('never indexes drafts, noindex pages or utility pages', function () {
    $hidden = SearchFixtures::page('en', 'hidden', 'Secret Roadmap', 'Confidential plans.');
    $hidden->seo()->create(['locale' => 'en', 'robots_index' => false]);
    SearchFixtures::page('en', 'search', 'Search Roadmap', 'Utility page.', PageKind::Search);
    $draft = SearchFixtures::page('en', 'draft', 'Draft Roadmap', 'Not live.');
    $draft->translations()->update(['status' => 'draft']);
    SearchFixtures::page('en', 'live', 'Public Roadmap', 'Live content.');
    SearchFixtures::index();

    expect(SiteSearchDocument::query()->pluck('title')->all())->toBe(['Public Roadmap'])
        ->and(resultLinks('roadmap', 'en'))->toBe(['/en/live/']);
});
