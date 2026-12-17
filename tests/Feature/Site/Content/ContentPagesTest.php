<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\FaqGroup;
use App\Models\Cms\PageTranslation;
use App\Site\Rendering\HandlerRegistry;
use App\Site\Rendering\SiteContext;
use Tests\Feature\Cms\CmsFixtures;
use Tests\Feature\Site\Content\ContentFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Sayfa türü işleyicileri (SSS, hakkımızda, yasal, özellik, serbest sayfa): şablon seçimi, SSR iskeleti, panel verisi.
*/

/** İki gruplu SSS verisi kurar. */
function faqFixtures(): void
{
    ContentFixtures::faqGroup('kurulum', ContentFixtures::everywhere('Kurulum'), [
        ['question' => ['tr' => 'Nasıl kurulur?', 'en' => 'How is it installed?'], 'answer' => ['tr' => '<p>Paketi yükleyin.</p>', 'en' => '<p>Upload the package.</p>']],
        ['question' => ['tr' => 'Gereksinimler nelerdir?', 'en' => 'What are the requirements?'], 'answer' => ['tr' => '<p>PHP ve MySQL.</p>', 'en' => '<p>PHP and MySQL.</p>']],
    ]);
    ContentFixtures::faqGroup('lisans', ContentFixtures::everywhere('Lisans'), [
        ['question' => ['tr' => 'Lisans nasıl çalışır?', 'en' => 'How does the licence work?'], 'answer' => ['tr' => '<p>Alan adına bağlanır.</p>', 'en' => '<p>It binds to the domain.</p>']],
    ]);
}

it('picks the dedicated handler for each content page kind and the core one for the rest', function (PageKind $kind, string $handler) {
    $page = SiteFixtures::everywhere($kind, 'sayfa');

    $selected = app(HandlerRegistry::class)->for(new SiteContext('tr', 'sayfa', $page, $kind->value));

    expect($selected::class)->toBe($handler);
})->with([
    [PageKind::Faq, 'App\\Site\\Rendering\\Handlers\\Content\\FaqPageHandler'],
    [PageKind::About, 'App\\Site\\Rendering\\Handlers\\Content\\AboutPageHandler'],
    [PageKind::Privacy, 'App\\Site\\Rendering\\Handlers\\Content\\LegalPageHandler'],
    [PageKind::Terms, 'App\\Site\\Rendering\\Handlers\\Content\\LegalPageHandler'],
    [PageKind::Cookies, 'App\\Site\\Rendering\\Handlers\\Content\\LegalPageHandler'],
    [PageKind::Kvkk, 'App\\Site\\Rendering\\Handlers\\Content\\LegalPageHandler'],
    [PageKind::Impressum, 'App\\Site\\Rendering\\Handlers\\Content\\LegalPageHandler'],
    [PageKind::Feature, 'App\\Site\\Rendering\\Handlers\\Content\\FeaturePageHandler'],
    [PageKind::Service, 'App\\Site\\Rendering\\Handlers\\Content\\ServicePageHandler'],
    [PageKind::Standard, 'App\\Site\\Rendering\\Handlers\\Content\\StandardPageHandler'],
]);

it('renders the faq page with one anchored section per group and an anchor list', function () {
    faqFixtures();
    SiteFixtures::everywhere(PageKind::Faq, 'sss');

    $html = $this->get('/sss/')->assertOk()->getContent();

    expect($html)->toContain('id="faq-kurulum"')->toContain('id="faq-lisans"')
        ->toContain('href="#faq-kurulum"')->toContain('href="#faq-lisans"')
        ->toContain('Nasıl kurulur?')->toContain('Lisans nasıl çalışır?')
        ->toContain('ui-faq-index')
        ->and(SiteFixtures::h1Count($html))->toBe(1)
        ->and(substr_count($html, 'class="ui-accordion-item"'))->toBe(3);
});

it('shows the group description and action button under the group heading, only where both label and a safe url exist', function () {
    faqFixtures();
    $group = FaqGroup::query()->where('key', 'kurulum')->firstOrFail();
    $group->setTranslations('description', ['tr' => 'Kurulum hakkında kısa notlar.', 'en' => 'Short notes about installation.']);
    $group->setTranslations('action_label', ['tr' => 'Destek Talebi Açın', 'en' => 'Open a support request']);
    $group->setTranslations('action_url', ['tr' => '/iletisim/', 'en' => 'javascript:alert(1)']);
    $group->save();
    SiteFixtures::everywhere(PageKind::Faq, 'sss');

    $tr = $this->get('/sss/')->assertOk()->getContent();
    $en = $this->get('/en/sss/')->assertOk()->getContent();

    expect($tr)->toContain('Kurulum hakkında kısa notlar.')->toContain('Destek Talebi Açın')->toContain('href="/iletisim/"')
        ->and($en)->toContain('Short notes about installation.')
        ->not->toContain('Open a support request')->not->toContain('javascript:alert');
});

it('wires the live faq search: component attribute, status line and the no-results state', function () {
    faqFixtures();
    SiteFixtures::everywhere(PageKind::Faq, 'sss');

    $html = $this->get('/sss/')->assertOk()->getContent();

    expect($html)->toContain('x-data="faqSearch"')->toContain('data-faq-status')->toContain('data-faq-empty')
        ->toContain('data-none="')->toContain('data-many="');
});

it('emits a single FAQPage node on the faq page even when the panel selects the FAQPage type', function () {
    faqFixtures();
    $page = SiteFixtures::everywhere(PageKind::Faq, 'sss');
    $page->seo()->create(['locale' => 'tr', 'schema_type' => 'FAQPage']);

    $html = $this->get('/sss/')->assertOk()->getContent();
    $faq = collect(ContentFixtures::jsonLd($html))->first(fn (array $node): bool => in_array('FAQPage', (array) $node['@type'], true));

    expect(ContentFixtures::countType($html, 'FAQPage'))->toBe(1)
        ->and($faq['mainEntity'])->toHaveCount(3)
        ->and($faq['@id'])->toBe(SiteFixtures::url('/sss/').'#webpage');
});

it('shows only the groups that have questions in the page language and links the site search', function () {
    faqFixtures();
    ContentFixtures::faqGroup('yalniz-tr', ['tr' => 'Yalnız Türkçe', 'en' => 'Turkish Only'], [
        ['question' => ['tr' => 'Sadece Türkçe soru?'], 'answer' => ['tr' => '<p>Evet.</p>']],
    ]);
    SiteFixtures::everywhere(PageKind::Faq, 'faq');

    $html = $this->get('/en/faq/')->assertOk()->getContent();

    expect($html)->not->toContain('id="faq-yalniz-tr"')->not->toContain('href="#faq-yalniz-tr"')->not->toContain('Sadece Türkçe soru?')
        ->toContain('id="faq-kurulum"')->toContain('href="#faq-kurulum"')
        ->and($this->get('/faq/')->assertOk()->getContent())->toContain('id="faq-yalniz-tr"')->toContain('Sadece Türkçe soru?');

    expect($html)->toContain('How is it installed?')->toContain('Search Questions')
        ->toContain('action="/en/search/"')->toContain('name="q"')
        ->toContain('Question Groups');
});

it('shows an empty state on the faq page without groups and keeps the single h1', function () {
    SiteFixtures::everywhere(PageKind::Faq, 'sss');

    $html = $this->get('/sss/')->assertOk()->getContent();

    expect($html)->toContain('Henüz Soru Eklenmedi')->not->toContain('ui-faq-index')
        ->and(SiteFixtures::h1Count($html))->toBe(1);
});

it('takes faq page seo, canonical and robots from the panel', function () {
    faqFixtures();
    $page = SiteFixtures::everywhere(PageKind::Faq, 'sss');
    $page->seo()->create(['locale' => 'tr', 'title' => 'Panel SSS Başlığı', 'canonical_url' => 'https://baska.example.org/sss/', 'robots_index' => false]);

    $html = $this->get('/sss/')->assertOk()->getContent();

    expect($html)->toContain('<title>Panel SSS Başlığı</title>')
        ->toContain('<link rel="canonical" href="https://baska.example.org/sss/">')
        ->toContain('noindex');
});

it('renders the legal page with update date, contents list and print control', function () {
    $page = SiteFixtures::page(PageKind::Privacy, ['tr' => 'gizlilik'], [
        ContentFixtures::block('rich_text', ['body' => '<h2>Toplanan Veriler</h2><p>Metin</p><h2>Haklar</h2><h3>Başvuru</h3><p>Metin</p>']),
    ]);
    PageTranslation::query()->where('page_id', $page->getKey())->update(['content_updated_at' => '2026-03-14 10:00:00']);

    $html = $this->get('/gizlilik/')->assertOk()->getContent();

    expect($html)->toContain('ui-legal')->toContain('data-toc="true"')
        ->toContain('Son Güncelleme')->toContain('<time datetime="2026-03-14">14 Mart 2026</time>')
        ->toContain('ui-split-aside')->toContain('ui-toc')
        ->toContain('href="#toplanan-veriler"')->toContain('href="#haklar"')->toContain('href="#basvuru"')
        ->toContain('<h2 id="toplanan-veriler">')
        ->toContain('x-data="printTrigger"')
        ->and(SiteFixtures::h1Count($html))->toBe(1)
        ->and($html)->toContain('data-embedded="true"')->not->toContain('ui-section-rich-text-toc');
});

it('hides the update date when the panel has none and drops the contents when there are no headings', function () {
    $page = SiteFixtures::page(PageKind::Terms, ['tr' => 'kosullar'], [ContentFixtures::block('rich_text', ['body' => '<p>Başlıksız metin</p>'])]);
    PageTranslation::query()->where('page_id', $page->getKey())->update(['content_updated_at' => null]);

    $html = $this->get('/kosullar/')->assertOk()->getContent();

    expect($html)->toContain('data-toc="false"')->not->toContain('<time')->not->toContain('ui-split-aside')->toContain('Başlıksız metin');
});

it('keeps canonical, robots and the page schema type on the legal page from the panel', function () {
    $page = SiteFixtures::page(PageKind::Cookies, ['tr' => 'cerezler'], [ContentFixtures::block('rich_text', ['body' => '<p>Metin</p>'])]);
    $page->seo()->create(['locale' => 'tr', 'canonical_url' => 'https://baska.example.org/cerezler/', 'robots_index' => false, 'robots_follow' => false]);

    $html = $this->get('/cerezler/')->assertOk()->getContent();

    expect($html)->toContain('<link rel="canonical" href="https://baska.example.org/cerezler/">')->toContain('noindex,nofollow');
});

it('lets the legal notice block feed the page contents on an impressum page', function () {
    ContentFixtures::legalEntity(['company_name' => 'Örnek A.Ş.']);
    SiteFixtures::page(PageKind::Impressum, ['tr' => 'kunye'], [
        ContentFixtures::block('legal_notice', ['variant' => 'impressum']),
        ContentFixtures::block('rich_text', ['body' => '<h2>Sorumluluk</h2><p>Metin</p>']),
    ]);

    $html = $this->get('/kunye/')->assertOk()->getContent();

    expect($html)->toContain('Örnek A.Ş.')->toContain('href="#yasal-kunye"')->toContain('href="#sorumluluk"');
});

it('renders the legal page in every language with translated chrome', function (string $locale, string $updated, string $title) {
    ContentFixtures::legalEntity(['company_name' => 'Acme']);
    $slugs = ['tr' => 'kunye', 'en' => 'imprint', 'de' => 'impressum', 'fr' => 'mentions', 'nl' => 'juridisch'];
    $page = SiteFixtures::page(PageKind::Impressum, $slugs, [ContentFixtures::block('legal_notice', ['variant' => 'impressum'])]);
    PageTranslation::query()->where('page_id', $page->getKey())->update(['content_updated_at' => '2026-05-02 09:00:00']);

    $path = $locale === 'tr' ? '/kunye/' : "/{$locale}/{$slugs[$locale]}/";
    $html = $this->get($path)->assertOk()->getContent();

    expect($html)->toContain($updated)->toContain($title)->toContain('<html lang="'.$locale.'"');
})->with([
    ['tr', 'Son Güncelleme', 'Yasal Künye'],
    ['en', 'Last Updated', 'Legal Notice'],
    ['de', 'Zuletzt aktualisiert', 'Impressum'],
    ['fr', 'Dernière mise à jour', 'Mentions légales'],
    ['nl', 'Laatst bijgewerkt', 'Juridische informatie'],
]);

it('renders the about page with the company details defined in the panel only', function () {
    ContentFixtures::legalEntity(['company_name' => 'Örnek Yazılım A.Ş.', 'mersis_number' => '0123'], phone: '+905551112233');
    SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda'], [ContentFixtures::block('rich_text', ['body' => '<p>Biz kimiz</p>'])]);

    $html = $this->get('/hakkimizda/')->assertOk()->getContent();

    expect($html)->toContain('Biz kimiz')->toContain('Şirket Bilgileri')
        ->toContain('Örnek Yazılım A.Ş.')->toContain('Mersis No')->toContain('href="tel:+905551112233"')
        ->not->toContain('Vergi Dairesi')
        ->and(SiteFixtures::h1Count($html))->toBe(1)
        ->and(ContentFixtures::countType($html, 'AboutPage'))->toBe(1);
});

it('omits the company details on the about page when none are defined', function () {
    ContentFixtures::legalEntity();
    SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda'], [ContentFixtures::block('rich_text', ['body' => '<p>Biz kimiz</p>'])]);

    $this->get('/hakkimizda/')->assertOk()->assertDontSee('Şirket Bilgileri');
});

it('renders a feature page with its product as eyebrow and the sibling features', function () {
    $product = CmsFixtures::page(PageKind::ProductErp, ['tr' => 'erp']);
    $feature = CmsFixtures::page(PageKind::Feature, ['tr' => 'stok-takibi'], parent: $product);
    CmsFixtures::page(PageKind::Feature, ['tr' => 'fatura'], parent: $product);
    CmsFixtures::page(PageKind::Feature, ['tr' => 'taslak'], published: false, parent: $product);
    $feature->translations()->update(['blocks' => [ContentFixtures::block('rich_text', ['body' => '<p>Stok metni</p>'])]]);

    $html = $this->get('/erp/stok-takibi/')->assertOk()->getContent();

    expect($html)->toMatch('#class="ui-page-header-eyebrow"[^>]*>\s*Erp\s*<#')
        ->toContain('Diğer Özellikler')->toContain('href="/erp/fatura/"')
        ->not->toContain('href="/erp/taslak/"')
        ->and(SiteFixtures::h1Count($html))->toBe(1);
});

it('lists the published child pages on a standard page', function () {
    $parent = CmsFixtures::page(PageKind::Standard, ['tr' => 'rehber']);
    CmsFixtures::page(PageKind::Standard, ['tr' => 'baslangic'], parent: $parent);
    CmsFixtures::page(PageKind::Standard, ['tr' => 'gizli'], published: false, parent: $parent);

    $html = $this->get('/rehber/')->assertOk()->getContent();

    expect($html)->toContain('Alt Sayfalar')->toContain('href="/rehber/baslangic/"')->not->toContain('/rehber/gizli/');
});

it('renders a service page on its own: parent eyebrow, published sub-services and the other services of the same parent', function () {
    $root = CmsFixtures::page(PageKind::Service, ['tr' => 'hizmetlerimiz']);
    $web = CmsFixtures::page(PageKind::Service, ['tr' => 'web-cozumleri'], parent: $root);
    CmsFixtures::page(PageKind::Service, ['tr' => 'web-tasarim'], parent: $web);
    CmsFixtures::page(PageKind::Service, ['tr' => 'web-gizli'], published: false, parent: $web);
    CmsFixtures::page(PageKind::Service, ['tr' => 'seo-cozumleri'], parent: $root);

    $html = $this->get('/hizmetlerimiz/web-cozumleri/')->assertOk()->getContent();

    expect($html)->toContain('ui-page-header-eyebrow')->toContain('Hizmetlerimiz')
        ->toContain('href="/hizmetlerimiz/web-cozumleri/web-tasarim/"')->not->toContain('web-gizli')
        ->toContain('Diğer Hizmetler')->toContain('href="/hizmetlerimiz/seo-cozumleri/"')
        ->and(SiteFixtures::h1Count($html))->toBe(1);
    $this->get('/hizmetlerimiz/web-cozumleri/web-gizli/')->assertNotFound();
});

it('shows no child section on a standard page without children', function () {
    CmsFixtures::page(PageKind::Standard, ['tr' => 'yalin']);

    $this->get('/yalin/')->assertOk()->assertDontSee('Alt Sayfalar');
});

it('answers markdown twins and 404 for unpublished content pages as before', function () {
    SiteFixtures::page(PageKind::Privacy, ['tr' => 'gizlilik'], [ContentFixtures::block('rich_text', ['body' => '<p>Metin</p>'])]);
    CmsFixtures::page(PageKind::Terms, ['tr' => 'kosullar'], published: false);

    $this->get('/gizlilik.md')->assertOk();
    $this->get('/kosullar/')->assertNotFound();
});
