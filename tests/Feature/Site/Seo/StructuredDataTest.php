<?php

use App\Site\Seo\JsonLd\SiteJsonLdFactory;
use App\Site\Seo\JsonLd\SiteSchemaValidator;
use App\Support\Seo\Data\PageSeoInput;
use App\Support\Seo\SeoResolver;
use Tests\Feature\Site\SiteFixtures;

it('emits one graph with Organization, WebSite and a SearchAction that points at the localized search page', function () {
    $resolved = app(SeoResolver::class)->resolve(new PageSeoInput(path: '/de', locale: 'de', title: 'Start'));
    $document = app(SiteJsonLdFactory::class)->graph($resolved, 'de')->toArray();
    $site = collect($document['@graph'])->firstWhere('@type', 'WebSite');

    expect($document['@context'])->toBe('https://schema.org')
        ->and(collect($document['@graph'])->pluck('@type')->flatten()->all())->toContain('Organization', 'WebSite', 'WebPage')
        ->and($site['potentialAction']['@type'])->toBe('SearchAction')
        ->and($site['potentialAction']['target']['urlTemplate'])->toBe(SiteFixtures::url('/de/search/').'?q={search_term_string}')
        ->and($site['potentialAction']['query-input'])->toBe('required name=search_term_string');
});

it('reports the missing required fields of an incomplete document', function () {
    $findings = (new SiteSchemaValidator)->validate(['@graph' => [
        ['@type' => 'BlogPosting', 'headline' => 'x'],
        ['@type' => 'Product', 'name' => 'x', 'offers' => ['@type' => 'Offer', 'price' => '10']],
        ['@type' => ['Organization', 'LocalBusiness'], 'name' => 'x', 'url' => 'https://example.org'],
    ]]);

    expect($findings)->toContain('BlogPosting.image', 'BlogPosting.datePublished', 'BlogPosting.author', 'Offer.priceCurrency', 'LocalBusiness.address')
        ->not->toContain('Organization.name');
});
