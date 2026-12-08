<?php

use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Site\Seo\JsonLd\SiteJsonLdFactory;
use App\Support\Seo\Data\PageSeoInput;
use App\Support\Seo\SeoResolver;

/** Site yapısal veri belgesinin `#organization` düğümü. */
function organizationNode(): array
{
    $resolved = app(SeoResolver::class)->resolve(new PageSeoInput(path: '/', locale: 'tr', title: 'Home'));

    return collect(app(SiteJsonLdFactory::class)->graph($resolved, 'tr')->toArray()['@graph'])
        ->first(fn (array $node): bool => str_ends_with($node['@id'] ?? '', '#organization'));
}

it('ships a structured default address from the settings migration', function () {
    expect(app(SeoSettings::class)->address)->toEqual([
        'street' => 'Cumhuriyet, 2233. Sk. No:4/A',
        'postal_code' => '41400',
        'city' => 'Gebze',
        'region' => 'Kocaeli',
        'country' => 'TR',
    ]);
});

it('emits LocalBusiness with address, contact details and opening hours', function () {
    $node = organizationNode();
    $general = app(GeneralSettings::class);

    expect($node['@type'])->toContain('LocalBusiness')
        ->and($node['address']['addressLocality'])->toBe('Gebze')
        ->and($node['address']['postalCode'])->toBe('41400')
        ->and($node['telephone'])->toBe($general->phone)
        ->and($node['email'])->toBe($general->support_email)
        ->and($node['openingHoursSpecification'])->not->toBeEmpty();
});

it('keeps the plain organization when the address has been cleared', function () {
    $seo = app(SeoSettings::class);
    $seo->address = ['street' => '', 'postal_code' => '', 'city' => '', 'region' => '', 'country' => ''];
    $seo->save();

    $node = organizationNode();

    expect($node['@type'])->toBe('Organization')->and($node)->not->toHaveKey('address');
});
