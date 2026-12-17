<?php

use App\Enums\Cms\PageKind;
use App\Site\Rendering\Sections\SectionMapperRegistry;
use App\Site\Rendering\SiteContext;
use Tests\Feature\Site\Content\ContentFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| İçerik bloklarının section eşleyicileri: her biri gerçek sayfa hattından (işleyici -> eşleyici -> görünüm) geçirilir.
*/

/** Serbest sayfayı (her çağrıda yeni adres) kurar ve sayfa HTML'ini döndürür. */
function contentPageHtml(array $blocks): string
{
    static $sequence = 0;
    $slug = 'ornek-'.++$sequence;

    SiteFixtures::page(PageKind::Standard, ['tr' => $slug], $blocks);

    return test()->get('/'.$slug.'/')->assertOk()->getContent();
}

/** Uzun, başlıklı metin gövdesi. */
function contentLongBody(int $headings = 3): string
{
    $html = '';

    for ($i = 1; $i <= $headings; $i++) {
        $html .= "<h2>Bölüm {$i}</h2><p>".str_repeat('Kayıtlar yalnız panelden yönetilir ve sürümlenir. ', 12).'</p>';
    }

    return $html;
}

it('registers one mapper for every content block key', function () {
    $keys = array_keys(app(SectionMapperRegistry::class)->all());

    expect($keys)->toContain('rich_text', 'image', 'table', 'faq', 'download', 'legal_notice');
});

it('renders rich text inside the prose component with server-side heading ids', function () {
    $html = contentPageHtml([ContentFixtures::block('rich_text', ['body' => '<h2>Veri Sorumlusu</h2><p>Metin</p><h3>Alt Başlık</h3><h2>Veri Sorumlusu</h2>'])]);

    expect($html)->toContain('class="ui-prose"')
        ->toContain('<h2 id="veri-sorumlusu">Veri Sorumlusu</h2>')
        ->toContain('<h3 id="alt-baslik">Alt Başlık</h3>')
        ->toContain('<h2 id="veri-sorumlusu-2">Veri Sorumlusu</h2>');
});

it('shows a contents list only for long text with enough headings', function () {
    $short = contentPageHtml([ContentFixtures::block('rich_text', ['body' => '<h2>A</h2><p>kısa</p><h2>B</h2><h2>C</h2>'])]);
    expect($short)->not->toContain('ui-section-rich-text-toc');

    $fewHeadings = contentPageHtml([ContentFixtures::block('rich_text', ['body' => contentLongBody(2)])]);
    expect($fewHeadings)->not->toContain('ui-section-rich-text-toc');
});

it('adds the contents list to long text and links every heading', function () {
    $html = contentPageHtml([ContentFixtures::block('rich_text', ['body' => contentLongBody(3)])]);

    expect($html)->toContain('ui-section-rich-text-toc')
        ->toContain('href="#bolum-1"')->toContain('href="#bolum-3"')
        ->toContain('<h2 id="bolum-2">');
});

it('sanitises rich text again at render time and drops unsafe links', function () {
    $html = contentPageHtml([ContentFixtures::block('rich_text', [
        'body' => '<p onclick="x()">Güvenli</p><script>alert(1)</script><a href="javascript:alert(1)">kötü</a><a href="/tr/iletisim">iç</a>',
    ])]);

    expect($html)->not->toContain('alert(1)')->not->toContain('onclick')->not->toContain('javascript:')
        ->toContain('href="/iletisim/"');
});

it('wraps rich text tables in a labelled scroll region', function () {
    $html = contentPageHtml([ContentFixtures::block('rich_text', ['body' => '<table><thead><tr><th scope="col">A</th></tr></thead><tbody><tr><td>1</td></tr></tbody></table>'])]);

    expect($html)->toContain('class="ui-prose-scroll"')->toContain('role="region"')->toContain('aria-label="Tablo"')->toContain('x-data="uiTableScroll"');
});

it('renders nothing for an empty rich text block', function () {
    $html = contentPageHtml([ContentFixtures::block('rich_text', ['body' => '  '])]);

    expect($html)->not->toContain('ui-section-rich-text');
});

it('renders an image figure with alt, caption, size and link attributes', function () {
    $media = ContentFixtures::image('ekran.png');

    $html = contentPageHtml([ContentFixtures::block('image', [
        'media' => $media->getKey(), 'alt' => 'Kontrol paneli özeti', 'caption' => 'Kontrol paneli', 'link' => 'https://dis.example.org/rapor',
    ])]);

    expect($html)->toContain('<figure class="ui-section-image-figure">')
        ->toContain('alt="Kontrol paneli özeti"')
        ->toContain('<figcaption class="ui-section-image-caption">Kontrol paneli</figcaption>')
        ->toContain('width="40" height="20"')
        ->toContain('loading="lazy"')->toContain('ekran.png')
        ->toContain('href="https://dis.example.org/rapor"')->toContain('rel="noopener noreferrer"');
});

it('drops an unsafe image link and omits the caption when empty', function () {
    $media = ContentFixtures::image();

    $html = contentPageHtml([ContentFixtures::block('image', ['media' => $media->getKey(), 'alt' => 'Görsel', 'link' => 'javascript:alert(1)'])]);

    expect($html)->toContain('<figure')->not->toContain('javascript:')->not->toContain('<figcaption')->not->toContain('ui-section-image-link');
});

it('renders nothing for an image whose media record is gone', function () {
    $html = contentPageHtml([ContentFixtures::block('image', ['media' => 999999, 'alt' => 'Yok'])]);

    expect($html)->not->toContain('ui-section-image');
});

it('renders a table with caption, column headers and padded rows', function () {
    $html = contentPageHtml([ContentFixtures::block('table', [
        'caption' => 'Plan Karşılaştırması',
        'header' => ['Plan', 'Kullanıcı', 'Fiyat'],
        'rows' => [['cells' => ['Başlangıç', '5']], ['cells' => ['Pro', '25', '99', 'fazla']]],
    ])]);

    expect($html)->toContain('<caption class="ui-table-caption">Plan Karşılaştırması</caption>')
        ->toContain('scope="col"')
        ->toContain('role="region" aria-label="Plan Karşılaştırması"')
        ->toContain('data-label="Fiyat"')
        ->not->toContain('fazla')
        ->and(substr_count($html, '<tr class="ui-table-row"'))->toBe(3);
});

it('falls back to a generic region label when the table has no caption', function () {
    $html = contentPageHtml([ContentFixtures::block('table', ['header' => ['A'], 'rows' => [['cells' => ['1']]]])]);

    expect($html)->toContain('aria-label="Tablo"')->not->toContain('<caption');
});

it('renders the faq block from an active group with rich answers', function () {
    $group = ContentFixtures::faqGroup('genel', ContentFixtures::everywhere('Genel Sorular'), [
        ['question' => ['tr' => 'Nasıl kurulur?'], 'answer' => ['tr' => '<p>Paketi <a href="/tr/iletisim">yükleyin</a>.</p><ul><li>Bir</li></ul>']],
        ['question' => ['tr' => 'Gizli soru'], 'answer' => ['tr' => '<p>Gizli</p>'], 'active' => false],
        ['question' => ['en' => 'English only'], 'answer' => ['en' => '<p>Only</p>']],
    ]);

    $html = contentPageHtml([ContentFixtures::block('faq', ['group_id' => $group->getKey(), 'intro' => 'Kısa giriş'])]);

    expect($html)->toContain('ui-section-faq-split')
        ->toContain('data-framed="false"')
        ->toContain('Genel Sorular')->toContain('Kısa giriş')
        ->toContain('Nasıl kurulur?')->toContain('<li>Bir</li>')->toContain('href="/iletisim/"')
        ->not->toContain('Gizli soru')->not->toContain('English only')
        ->and(substr_count($html, 'class="ui-accordion-item"'))->toBe(1);
});

it('uses the block title instead of the group name', function () {
    $group = ContentFixtures::faqGroup('genel', ContentFixtures::everywhere('Grup Adı'), [
        ['question' => ['tr' => 'Soru?'], 'answer' => ['tr' => '<p>Cevap</p>']],
    ]);

    $titled = contentPageHtml([ContentFixtures::block('faq', ['group_id' => $group->getKey(), 'title' => 'Özel Başlık'])]);
    expect($titled)->toContain('Özel Başlık')->not->toContain('Grup Adı');
});

it('lets the faq block override the group description and action button', function () {
    $group = ContentFixtures::faqGroup('genel', ContentFixtures::everywhere('Genel Sorular'), [
        ['question' => ['tr' => 'Soru?'], 'answer' => ['tr' => '<p>Cevap.</p>']],
    ]);
    $group->setTranslations('description', ['tr' => 'Grup açıklaması']);
    $group->setTranslations('action_label', ['tr' => 'Grup Düğmesi']);
    $group->setTranslations('action_url', ['tr' => '/iletisim/']);
    $group->save();

    $inherited = contentPageHtml([ContentFixtures::block('faq', ['group_id' => $group->getKey()])]);
    $overridden = contentPageHtml([ContentFixtures::block('faq', ['group_id' => $group->getKey(), 'intro' => 'Blok açıklaması', 'action_label' => 'Blok Düğmesi', 'action_url' => '/hakkimizda/'])]);

    expect($inherited)->toContain('Grup açıklaması')->toContain('Grup Düğmesi')
        ->and($overridden)->toContain('Blok açıklaması')->toContain('Blok Düğmesi')->not->toContain('Grup Düğmesi');
});

it('omits the faq section when the group is inactive', function () {
    $group = ContentFixtures::faqGroup('genel', ContentFixtures::everywhere('Grup Adı'), [
        ['question' => ['tr' => 'Soru?'], 'answer' => ['tr' => '<p>Cevap</p>']],
    ]);
    $group->update(['is_active' => false]);

    expect(contentPageHtml([ContentFixtures::block('faq', ['group_id' => $group->getKey()])]))->not->toContain('ui-section-faq-split');
});

it('emits exactly one FAQPage node when a page carries two faq blocks of the same questions', function () {
    $group = ContentFixtures::faqGroup('genel', ContentFixtures::everywhere('Genel'), [
        ['question' => ['tr' => 'Soru bir?'], 'answer' => ['tr' => '<p>Cevap bir</p>']],
        ['question' => ['tr' => 'Soru iki?'], 'answer' => ['tr' => '<p>Cevap iki</p>']],
    ]);
    $block = ContentFixtures::block('faq', ['group_id' => $group->getKey()]);

    $html = contentPageHtml([$block, ContentFixtures::block('rich_text', ['body' => '<p>ara</p>']), $block]);
    $faq = collect(ContentFixtures::jsonLd($html))->first(fn (array $node): bool => in_array('FAQPage', (array) $node['@type'], true));

    expect(ContentFixtures::countType($html, 'FAQPage'))->toBe(1)
        ->and($faq['mainEntity'])->toHaveCount(2);
});

it('merges a panel supplied FAQPage node into the single page node', function () {
    $group = ContentFixtures::faqGroup('genel', ContentFixtures::everywhere('Genel'), [
        ['question' => ['tr' => 'Soru bir?'], 'answer' => ['tr' => '<p>Cevap bir</p>']],
    ]);
    $page = SiteFixtures::page(PageKind::Standard, ['tr' => 'ornek'], [ContentFixtures::block('faq', ['group_id' => $group->getKey()])]);
    $page->seo()->create(['locale' => 'tr', 'schema_type' => 'FAQPage', 'schema_custom_jsonld' => json_encode([
        '@context' => 'https://schema.org', '@type' => 'FAQPage',
        'mainEntity' => [['@type' => 'Question', 'name' => 'Panel sorusu?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Panel cevabı']]],
    ])]);

    $html = $this->get('/ornek/')->assertOk()->getContent();
    $nodes = ContentFixtures::jsonLd($html);
    $faq = collect($nodes)->filter(fn (array $node): bool => in_array('FAQPage', (array) $node['@type'], true));

    expect($faq)->toHaveCount(1)
        ->and(collect($faq->first()['mainEntity'])->pluck('name')->all())->toBe(['Soru bir?', 'Panel sorusu?'])
        ->and($faq->first()['@id'])->toEndWith('#webpage');
});

it('renders a download card with type, size and a download link', function () {
    $media = ContentFixtures::pdf('fiyat-listesi.pdf');

    $html = contentPageHtml([ContentFixtures::block('download', ['title' => 'Fiyat Listesi', 'description' => 'Güncel fiyatlar', 'media' => $media->getKey()])]);

    expect($html)->toContain('ui-section-download-card')
        ->toContain('Fiyat Listesi')->toContain('Güncel fiyatlar')
        ->toContain('download="fiyat-listesi.pdf"')
        ->toContain('rel="noopener noreferrer"')
        ->toContain('<span>PDF</span>')->toContain('KB')
        ->toContain('İndir');
});

it('uses the custom button label on the download card', function () {
    $media = ContentFixtures::pdf();

    expect(contentPageHtml([ContentFixtures::block('download', ['title' => 'Kılavuz', 'media' => $media->getKey(), 'button_label' => 'Kılavuzu Al'])]))->toContain('Kılavuzu Al');
});

it('skips the download card when the file record is gone', function () {
    $media = ContentFixtures::pdf();
    SiteFixtures::page(PageKind::Standard, ['tr' => 'indir'], [ContentFixtures::block('download', ['title' => 'Kılavuz', 'media' => $media->getKey()])]);
    $media->delete();

    $this->get('/indir/')->assertOk()->assertDontSee('ui-section-download-card', false);
});

it('renders the legal notice table with only the defined rows', function () {
    ContentFixtures::legalEntity(['company_name' => 'Örnek Yazılım A.Ş.', 'mersis_number' => '0123456789012345', 'tax_office' => 'Kadıköy'], email: 'bilgi@example.org');

    $html = contentPageHtml([ContentFixtures::block('legal_notice', ['variant' => 'impressum', 'intro' => 'Yasal bilgilerimiz.'])]);

    expect($html)->toContain('Yasal Künye')->toContain('Yasal bilgilerimiz.')
        ->toContain('Şirket Unvanı')->toContain('Örnek Yazılım A.Ş.')
        ->toContain('Mersis No')->toContain('Vergi Dairesi')
        ->toContain('href="mailto:bilgi@example.org"')
        ->not->toContain('Yetkili Temsilci')->not->toContain('Vergi No<')->not->toContain('KEP Adresi')->not->toContain('Telefon')->not->toContain('Adres<');
});

it('titles the legal notice by variant', function (string $variant, string $title) {
    ContentFixtures::legalEntity(['company_name' => 'Örnek']);

    expect(contentPageHtml([ContentFixtures::block('legal_notice', ['variant' => $variant])]))->toContain($title);
})->with([['impressum', 'Yasal Künye'], ['privacy', 'Veri Sorumlusu'], ['kvkk', 'Veri Sorumlusu Bilgileri']]);

it('shows only the intro when no legal entity data is defined and nothing when both are missing', function () {
    ContentFixtures::legalEntity();

    $introOnly = contentPageHtml([ContentFixtures::block('legal_notice', ['variant' => 'privacy', 'intro' => 'Yalnız giriş'])]);
    expect($introOnly)->toContain('Yalnız giriş')->not->toContain('ui-dl');

    $nothing = SiteFixtures::page(PageKind::Standard, ['tr' => 'bos'], [ContentFixtures::block('legal_notice', ['variant' => 'privacy'])]);
    $this->get('/bos/')->assertOk()->assertDontSee('ui-section-legal-notice', false);
});

it('renders the content sections without brand literals and with the page context locale', function () {
    ContentFixtures::legalEntity(['company_name' => 'Acme GmbH']);
    SiteFixtures::page(PageKind::Standard, ['tr' => 'ornek', 'de' => 'beispiel'], [ContentFixtures::block('legal_notice', ['variant' => 'impressum'])]);

    $html = $this->get('/de/beispiel/')->assertOk()->getContent();

    expect($html)->toContain('Impressum')->toContain('Firmenname')->toContain('Acme GmbH');
});

it('keeps every section a plain mapper output so the block wrapper owns spacing and tone', function () {
    $mapper = app(SectionMapperRegistry::class)->get('rich_text');

    $output = (string) $mapper->render(['body' => '<p>Düz</p>'], new SiteContext('tr', 'x'));

    expect($output)->toContain('ui-section-rich-text')->not->toContain('ui-block');
});
