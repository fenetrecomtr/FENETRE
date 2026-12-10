<?php

use App\Enums\Cms\PageKind;
use App\Models\User;
use App\Site\Audit\InternalLinkAuditor;
use Tests\Feature\Site\SiteFixtures;

/*
| İç bağlantı denetimi: yayımlı blokların bağlantı alanları ve zengin metin `href` değerleri yol dizinine ve kayıtlı
| rotalara karşı sınanır. Ana dil adresleri öneksizdir; öneksiz bağlantı da denetlenir.
*/

/** @return list<string> Denetimin kırık bulduğu adresler (sıralı). */
function brokenLinks(): array
{
    $urls = array_column(app(InternalLinkAuditor::class)->run(), 'url');
    sort($urls);

    return $urls;
}

/** @param  list<string>  $urls */
function linkBlock(array $urls): array
{
    $body = implode('', array_map(fn (string $url): string => '<p><a href="'.$url.'">x</a></p>', $urls));

    return ['type' => 'rich_text', 'data' => ['body' => $body]];
}

beforeEach(function () {
    SiteFixtures::page(PageKind::Home, ['tr' => '', 'en' => '']);
    SiteFixtures::page(PageKind::Contact, ['tr' => 'iletisim', 'en' => 'contact']);
});

it('reads the blocks of published content and reports missing targets with and without a language prefix', function () {
    SiteFixtures::page(PageKind::Standard, ['tr' => 'kaynak'], [
        ['type' => 'hero', 'data' => ['title' => 'x', 'buttons' => [['label' => 'x', 'url' => '/yok/', 'style' => 'primary']]]],
        ['type' => 'feature_split', 'data' => ['title' => 'x', 'cta_url' => '/en/missing/']],
        linkBlock(['/tr/iletisim', '/olmayan-sayfa?a=1&amp;b=2']),
    ]);

    expect(brokenLinks())->toBe(['/en/missing/', '/olmayan-sayfa?a=1&b=2', '/tr/iletisim', '/yok/']);
    $this->artisan('site:audit-links')->assertFailed();
});

it('accepts published pages, registered endpoints, files and technical addresses', function () {
    SiteFixtures::page(PageKind::Standard, ['tr' => 'kaynak'], [linkBlock([
        '/', '/en/', '/iletisim/', '/iletisim', '/en/contact/#form', '/iletisim.md', '/robots.txt', '/storage/belge.pdf', '/admin/login',
        '/checkout?plan=x', '/status', '/support', '/giris/', '/search/?q=a', '/en/search/', '//cdn.example.test/a', 'https://example.test/yok',
    ])]);

    expect(brokenLinks())->toBe([]);
    $this->artisan('site:audit-links')->assertSuccessful();
});

it('treats only link fields as plain addresses, not any text that starts with a slash', function () {
    SiteFixtures::page(PageKind::Standard, ['tr' => 'kaynak'], [
        ['type' => 'stats', 'data' => ['items' => [['value' => '10', 'suffix' => '/ay', 'label' => '/yil']]]],
        ['type' => 'image', 'data' => ['link' => '/kirik-gorsel-baglantisi/']],
    ]);

    expect(brokenLinks())->toBe(['/kirik-gorsel-baglantisi/']);
});

it('ignores deleted content whose language rows still say published, in the audit and in the link refresh', function () {
    $page = SiteFixtures::page(PageKind::Standard, ['tr' => 'silinen'], [
        ['type' => 'image', 'data' => ['link' => '/tr/iletisim']],
    ]);
    $page->delete();

    $this->artisan('site:seed-refresh', ['--apply' => true])->assertSuccessful();
    expect($page->translations()->firstOrFail()->blocks[0]['data']['link'])->toBe('/tr/iletisim')
        ->and(brokenLinks())->toBe([]);
});

it('notifies active page editors once per cooldown when broken links are found', function () {
    $editor = User::factory()->owner()->create();
    SiteFixtures::page(PageKind::Standard, ['tr' => 'kaynak'], [linkBlock(['/yok/'])]);

    $this->artisan('site:audit-links')->assertFailed();
    $this->artisan('site:audit-links')->assertFailed();

    expect($editor->notifications()->count())->toBe(1);
});
