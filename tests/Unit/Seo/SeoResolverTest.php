<?php

use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Support\Seo\Data\PageSeoInput;
use App\Support\Seo\Html\HtmlTags;
use App\Support\Seo\SeoResolver;
use App\Support\Seo\Templates\TemplateRenderer;

/** Marka ve adres ayar tohumundan bağımsız, nötr değerlere sabitlenir: beklentiler bu değerlerden türer. */
beforeEach(function () {
    $general = app(GeneralSettings::class);
    $general->brand_name = 'Acme';
    $general->site_name = 'Acme';
    $general->site_url = 'https://acme.example';
    $general->save();
});

it('renders template variables, strips html and trims dangling separators', function () {
    $renderer = app(TemplateRenderer::class);

    expect($renderer->render('%title% %sep% %site_name%', ['title' => '<b>Merhaba</b>   dünya']))->toBe('Merhaba dünya - Acme')
        ->and($renderer->render('%title% %sep% %site_name%', ['title' => '']))->toBe('Acme')
        ->and($renderer->render('%title% %sep% %site_name%', ['title' => 'A', 'site_name' => 'Sahte']))->toBe('A - Acme')
        ->and($renderer->render('%unknown%x', []))->toBe('x')
        ->and($renderer->unknown('%title% %nope% %other%'))->toBe(['nope', 'other']);
});

it('keeps non-breaking spaces while collapsing regular whitespace', function () {
    $renderer = app(TemplateRenderer::class);

    // Fransızca noktalama öncesi U+00A0 ve U+202F korunur; sıradan boşluklar tek boşluğa iner.
    expect($renderer->render('%title%', ['title' => "ERP et CRM\u{00A0}:   une\n plateforme\u{202F}!"]))
        ->toBe("ERP et CRM\u{00A0}: une plateforme\u{202F}!");
});

it('resolves with the record, template, default, site chain', function () {
    $settings = app(SeoSettings::class);
    $settings->title_templates = ['plan' => ['title' => '%plan_name% %sep% %site_name%']];
    $settings->default_description = ['tr' => 'Site açıklaması'];
    $settings->save();
    $resolver = app(SeoResolver::class);

    $own = $resolver->resolve(new PageSeoInput(path: '/p/', locale: 'tr', type: 'plan', title: 'Elle Başlık', variables: ['plan_name' => 'Temel']));
    $template = $resolver->resolve(new PageSeoInput(path: '/p/', locale: 'tr', type: 'plan', variables: ['plan_name' => 'Temel']));
    $site = $resolver->resolve(new PageSeoInput(path: '/p/', locale: 'tr', type: 'page'));

    expect($own->title)->toBe('Elle Başlık')
        ->and($template->title)->toBe('Temel - Acme')
        ->and($site->title)->toBe('Acme')
        ->and($site->description)->toBe('Site açıklaması');
});

it('builds canonical, robots, social fallbacks and hreflang with x-default', function () {
    $seo = app(SeoResolver::class)->resolve(new PageSeoInput(
        path: '/hakkimizda/?utm_source=x#top',
        locale: 'tr',
        title: 'Başlık',
        description: 'Açıklama',
        image: '/media/og.jpg',
        alternates: ['tr' => '/hakkimizda/', 'en' => '/en/about/'],
    ));

    expect($seo->canonicalUrl)->toBe('https://acme.example/hakkimizda/')
        ->and($seo->robots)->toStartWith('index,follow,max-image-preview:large')
        ->and($seo->og['title'])->toBe('Başlık')
        ->and($seo->og['image']['url'])->toBe('https://acme.example/media/og.jpg')
        ->and($seo->twitter['card'])->toBe('summary_large_image')
        ->and($seo->twitter['description'])->toBe('Açıklama')
        ->and(array_column($seo->alternates, 'hreflang'))->toBe(['tr', 'en', 'x-default'])
        ->and($seo->alternates[2]['href'])->toBe('https://acme.example/hakkimizda/');
});

it('marks noindex pages and the staging switch as non indexable', function () {
    $resolver = app(SeoResolver::class);

    expect($resolver->resolve(new PageSeoInput(path: '/a', locale: 'tr', noindex: true, nofollow: true))->robots)->toBe('noindex,nofollow');

    $settings = app(SeoSettings::class);
    $settings->noindex_site = true;
    $settings->save();

    expect($resolver->resolve(new PageSeoInput(path: '/a', locale: 'tr'))->indexable)->toBeFalse();
});

it('renders a clean escaped head without empty attributes', function () {
    $settings = app(SeoSettings::class);
    $settings->google_site_verification = 'abc123';
    $settings->twitter_site = 'marka';
    $settings->save();

    $seo = app(SeoResolver::class)->resolve(new PageSeoInput(path: '/', locale: 'tr', title: 'A "q" & <b>', description: 'D'));
    $html = (string) app(HtmlTags::class)->render($seo, '{"a": 1}');

    expect($html)->toContain('<title>A &quot;q&quot; &amp;</title>')
        ->and($html)->toContain('<link rel="canonical" href="https://acme.example/">')
        ->and($html)->toContain('<meta name="google-site-verification" content="abc123">')
        ->and($html)->toContain('<meta property="og:locale" content="tr_TR">')
        ->and($html)->toContain('<script type="application/ld+json">')
        ->and($html)->not->toContain('content=""')
        ->and($html)->not->toContain('og:image')
        ->and($html)->not->toMatch('/\n\s*\n/')
        ->and(explode("\n", $html)[0])->toStartWith('        <title>');
});
