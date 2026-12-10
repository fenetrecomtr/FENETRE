<?php

use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Support\Seo\Data\PageSeoInput;
use App\Support\Seo\JsonLd\Builders\ArticleBuilder;
use App\Support\Seo\JsonLd\Builders\BreadcrumbListBuilder;
use App\Support\Seo\JsonLd\Builders\CustomJsonLdBuilder;
use App\Support\Seo\JsonLd\Builders\FaqPageBuilder;
use App\Support\Seo\JsonLd\Builders\LocalBusinessBuilder;
use App\Support\Seo\JsonLd\Builders\OrganizationBuilder;
use App\Support\Seo\JsonLd\Builders\ProductBuilder;
use App\Support\Seo\JsonLd\Builders\WebPageBuilder;
use App\Support\Seo\JsonLd\Builders\WebSiteBuilder;
use App\Support\Seo\JsonLd\JsonLdGraph;
use App\Support\Seo\JsonLd\JsonLdValidator;
use App\Support\Seo\SeoResolver;
use App\Support\Seo\SiteIdentity;
use App\Support\Seo\Text;

/** Marka ve adres ayar tohumundan bağımsız, nötr değerlere sabitlenir: beklentiler bu değerlerden türer. */
beforeEach(function () {
    $general = app(GeneralSettings::class);
    $general->brand_name = 'Acme';
    $general->site_name = 'Acme';
    $general->site_url = 'https://acme.example';
    $general->save();
});

function seoSiteIdentity(): SiteIdentity
{
    return app(SiteIdentity::class);
}

it('merges nodes with the same @id and prunes empty values', function () {
    $graph = (new JsonLdGraph)
        ->add(['@type' => 'Thing', '@id' => 'https://x/#a', 'name' => 'A', 'empty' => '', 'nothing' => null, 'list' => []])
        ->add(['@id' => 'https://x/#a', 'description' => 'D'])
        ->add(null)
        ->toArray();

    expect($graph['@context'])->toBe('https://schema.org')
        ->and($graph['@graph'])->toHaveCount(1)
        ->and($graph['@graph'][0])->toBe(['@type' => 'Thing', '@id' => 'https://x/#a', 'name' => 'A', 'description' => 'D']);
});

it('escapes script-breaking characters and keeps unicode readable', function () {
    $json = (new JsonLdGraph)->add(['@type' => 'Thing', '@id' => 'https://x/#a', 'name' => '</script><script>alert(1)</script> Şişli'])->toJson();

    expect($json)->not->toContain('</script>');
    expect($json)->toContain('\u003C/script\u003E')->toContain('Şişli');
    expect(json_decode($json, true)['@graph'][0]['name'])->toBe('</script><script>alert(1)</script> Şişli');
});

it('builds an organization from settings with an absolute @id', function () {
    $node = (new OrganizationBuilder(seoSiteIdentity()))->build();

    expect($node['@type'])->toBe(['Organization', 'LocalBusiness'])
        ->and($node['@id'])->toBe('https://acme.example/#organization')
        ->and($node['name'])->toBe('Acme')
        ->and($node['contactPoint'][0]['availableLanguage'])->toBe(['tr', 'en', 'de', 'fr', 'nl']);
});

it('maps working hours to opening hours specifications and skips closed days', function () {
    $seo = app(SeoSettings::class);
    $seo->address = ['street' => 'Sk. 1', 'postal_code' => '41400', 'city' => 'Gebze', 'region' => 'Kocaeli', 'country' => 'TR'];
    $seo->geo = ['lat' => '40.8', 'lng' => '29.4'];
    $seo->save();

    $general = app(GeneralSettings::class);
    $hours = $general->working_hours;
    $hours[6]['is_open'] = false;
    $general->working_hours = $hours;
    $general->save();

    $node = (new LocalBusinessBuilder(seoSiteIdentity()))->build();
    $specs = collect($node['openingHoursSpecification']);

    expect($node['@type'])->toBe('LocalBusiness')
        ->and($node['address']['addressLocality'])->toBe('Gebze')
        ->and($node['geo']['latitude'])->toBe('40.8')
        ->and($specs->pluck('dayOfWeek')->flatten()->all())->not->toContain('Sunday')
        ->and($specs->firstWhere('opens', '08:00')['dayOfWeek'])->toBe(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'])
        ->and($specs->firstWhere('opens', '10:00')['dayOfWeek'])->toBe(['Saturday']);
});

it('skips the local business node when no address is configured', function () {
    $seo = app(SeoSettings::class);
    $seo->address = ['street' => '', 'postal_code' => '', 'city' => '', 'region' => '', 'country' => ''];
    $seo->save();

    expect((new LocalBusinessBuilder(seoSiteIdentity()))->build())->toBeNull();
});

it('merges the local business node into the organization node', function () {
    $seo = app(SeoSettings::class);
    $seo->address = ['street' => 'Sk. 1', 'postal_code' => '', 'city' => 'Gebze', 'region' => '', 'country' => 'TR'];
    $seo->save();

    $graph = (new JsonLdGraph)->add((new OrganizationBuilder(seoSiteIdentity()))->build())->add((new LocalBusinessBuilder(seoSiteIdentity()))->build())->toArray();

    expect($graph['@graph'])->toHaveCount(1)
        ->and($graph['@graph'][0]['@type'])->toBe(['Organization', 'LocalBusiness'])
        ->and($graph['@graph'][0])->toHaveKeys(['contactPoint', 'address']);
});

it('builds website, breadcrumb and webpage nodes that reference each other', function () {
    $seo = app(SeoResolver::class)->resolve(new PageSeoInput(
        path: '/plans/basic/', locale: 'tr', title: 'Temel Plan', description: 'Açıklama',
        breadcrumbs: [['name' => 'Ana Sayfa', 'url' => 'https://acme.example/'], ['name' => 'Temel', 'url' => 'https://acme.example/plans/basic/']],
    ));

    $site = (new WebSiteBuilder(seoSiteIdentity(), 'tr', 'https://acme.example/search/?q={search_term_string}'))->build();
    $page = (new WebPageBuilder(seoSiteIdentity(), $seo, 'tr'))->build();
    $crumbs = (new BreadcrumbListBuilder($seo->canonicalUrl, $seo->breadcrumbs))->build();

    expect($site['potentialAction']['@type'])->toBe('SearchAction')
        ->and($site['potentialAction']['query-input'])->toBe('required name=search_term_string')
        ->and($page['breadcrumb']['@id'])->toBe($crumbs['@id'])
        ->and($page['isPartOf']['@id'])->toBe($site['@id'])
        ->and($crumbs['itemListElement'][1]['position'])->toBe(2);
});

it('omits the breadcrumb node and search action when they do not apply', function () {
    expect((new BreadcrumbListBuilder('https://x/a', [['name' => 'A', 'url' => 'https://x']]))->build())->toBeNull()
        ->and((new WebSiteBuilder(seoSiteIdentity(), 'tr'))->build()['potentialAction'])->toBeNull();
});

it('formats product prices with brick/math strings and billing units', function () {
    $node = (new ProductBuilder(seoSiteIdentity(), 'https://x/p', 'Plan', 'D', [
        ['amount' => '199.0000', 'currency' => 'TRY', 'period' => 'monthly'],
        ['amount' => '1999.995', 'currency' => 'USD', 'period' => 'yearly'],
    ]))->build();

    expect($node['offers'])->toHaveCount(2)
        ->and($node['offers'][0]['price'])->toBe('199.00')
        ->and($node['offers'][0]['priceCurrency'])->toBe('TRY')
        ->and($node['offers'][0]['priceSpecification']['unitCode'])->toBe('MON')
        ->and($node['offers'][1]['price'])->toBe('2000.00')
        ->and($node['offers'][1]['priceSpecification']['unitCode'])->toBe('ANN')
        ->and($node)->not->toHaveKey('aggregateRating');
});

it('builds articles with a capped headline and FAQ pages without empty questions', function () {
    $article = (new ArticleBuilder(seoSiteIdentity(), 'https://x/a', str_repeat('b', 150), '2026-01-01T10:00:00+03:00', '2026-01-02T10:00:00+03:00', ['https://x/i.jpg'], ['name' => 'Yazar']))->build();
    $faq = (new FaqPageBuilder('https://x/f', [['question' => 'S?', 'answer' => '<p>Cevap</p>'], ['question' => '', 'answer' => 'x']]))->build();

    expect(mb_strlen($article['headline']))->toBe(110)
        ->and($article['author']['@type'])->toBe('Person')
        ->and($faq['mainEntity'])->toHaveCount(1)
        ->and($faq['mainEntity'][0]['acceptedAnswer']['text'])->toBe('Cevap')
        ->and((new FaqPageBuilder('https://x/f', []))->build())->toBeNull();
});

it('reports missing required fields without a network call', function () {
    $validator = new JsonLdValidator;
    $findings = $validator->validate(['@graph' => [['@type' => 'Article', 'headline' => 'x'], ['@type' => 'BreadcrumbList', 'itemListElement' => [['a']]]]]);

    $missing = fn (string $type, string $field): string => __('seo.validation.jsonld.missing_field', ['type' => $type, 'field' => $field]);

    expect($findings)->toHaveCount(4)
        ->toContain($missing('Article', 'image'), $missing('Article', 'datePublished'), $missing('Article', 'author'))
        ->toContain(__('seo.validation.jsonld.breadcrumb_items'));
    expect($validator->validate((new JsonLdGraph)->add((new OrganizationBuilder(seoSiteIdentity()))->build())->toArray()))->toBe([]);
});

it('validates custom JSON-LD strictly', function () {
    $validator = new JsonLdValidator;

    expect($validator->validateCustom('{"@context":"https://schema.org","@type":"Thing"}'))->toBeNull()
        ->and($validator->validateCustom('{"@type":"Thing"}'))->not->toBeNull()
        ->and($validator->validateCustom('not json'))->not->toBeNull()
        ->and($validator->validateCustom('{"@context":"x","a":"</script>"}'))->not->toBeNull()
        ->and((new CustomJsonLdBuilder('{"@context":"https://schema.org","@type":"Thing","name":"A"}'))->build())->toBe(['@type' => 'Thing', 'name' => 'A']);
});

it('replaces list fields instead of mixing them by index when merging nodes', function () {
    $graph = (new JsonLdGraph)
        ->add(['@id' => 'https://x/#a', '@type' => 'Organization', 'sameAs' => ['https://one', 'https://two'], 'name' => 'A'])
        ->add(['@id' => 'https://x/#a', '@type' => 'LocalBusiness', 'sameAs' => ['https://three'], 'name' => null])
        ->toArray();

    expect($graph['@graph'][0]['sameAs'])->toBe(['https://three'])
        ->and($graph['@graph'][0]['name'])->toBe('A')
        ->and($graph['@graph'][0]['@type'])->toBe(['Organization', 'LocalBusiness']);
});

it('keeps a single type as a string when merged types are identical', function () {
    $graph = (new JsonLdGraph)->add(['@id' => 'https://x/#a', '@type' => 'Thing'])->add(['@id' => 'https://x/#a', '@type' => 'Thing'])->toArray();

    expect($graph['@graph'][0]['@type'])->toBe('Thing');
});

it('flattens a custom @graph document into separate nodes', function () {
    $json = '{"@context":"https://schema.org","@graph":[{"@type":"Thing","@id":"https://x/#1","name":"A"},{"@type":"Thing","@id":"https://x/#2","name":"B"}]}';
    $builder = new CustomJsonLdBuilder($json);

    $graph = (new JsonLdGraph)->addMany($builder->nodes())->toArray();

    expect($builder->build())->toBeNull()
        ->and($graph['@graph'])->toHaveCount(2)
        ->and($graph['@graph'][0])->not->toHaveKey('@graph');
});

it('ignores custom json-ld with a foreign context', function () {
    expect((new CustomJsonLdBuilder('{"@context":"https://evil.example/ctx","@type":"Thing"}'))->nodes())->toBe([])
        ->and((new JsonLdValidator)->validateCustom('{"@context":"https://evil.example/ctx","@type":"Thing"}'))->not->toBeNull()
        ->and((new JsonLdValidator)->validateCustom('{"@context":"https://schema.org/","@type":"Thing"}'))->toBeNull();
});

it('re-encodes custom json-ld so markup characters can never break out of the script tag', function () {
    $raw = '{"@context":"https://schema.org","@type":"Thing","name":"<!--<script>a & b"}';
    $safe = (new JsonLdValidator)->sanitizeCustom($raw);

    expect($safe)->not->toContain('<')->not->toContain('>')->not->toContain('&')
        ->and(json_decode($safe, true)['name'])->toBe('<!--<script>a & b')
        ->and((new JsonLdValidator)->sanitizeCustom('{"@type":"Thing"}'))->toBeNull();
});

it('collapses line breaks and control characters to single spaces', function () {
    expect(Text::singleLine("A\r\n## B\x00\u{2028}C  D "))->toBe('A ## B C D')
        ->and(Text::singleLine(null))->toBe('');
});
