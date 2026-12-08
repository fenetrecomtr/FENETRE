<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\FaqGroup;
use App\Models\Cms\FaqItem;
use App\Site\Blocks\BlockRegistry;
use App\Site\Blocks\HtmlText;
use App\Site\Seo\Sitemap\SitemapBuilder;
use App\Site\Seo\Sitemap\SitemapEntry;
use App\Site\Seo\Sitemap\SitemapSource;
use App\Site\Settings\SiteSettings;
use Database\Seeders\CmsSiteSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Site\Blog\BlogFixtures;
use Tests\Feature\Site\Pricing\PricingFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Markdown ikizi HTML sayfasının ana içeriğini taşır: veri destekli bloklar ve liste sayfaları boş ikiz vermez,
| görünürlük penceresi ve teklif usulü modül kuralı ikizde de geçerlidir, iç değerler sızmaz.
*/

beforeEach(fn () => Storage::fake(config('media-library.disk_name')));

/** @return list<string> Sayfanın `<main>` içindeki ana içerik H1-H3 metinleri (yan kutular ve ilgili yazılar sayılmaz). */
function mainHeadings(string $html): array
{
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="utf-8">'.$html);
    $headings = [];

    foreach ((new DOMXPath($document))->query('//main//*[self::h1 or self::h2 or self::h3][not(ancestor::form)][not(ancestor::aside)][not(ancestor::section[@aria-labelledby="blog-related-title"])][not(contains(concat(" ", @class, " "), " ui-sr-only "))]') as $node) {
        foreach ((new DOMXPath($document))->query('.//*[contains(concat(" ", @class, " "), " ui-sr-only ")]', $node) as $hidden) {
            $hidden->parentNode->removeChild($hidden);
        }

        $headings[] = trim((string) preg_replace('/\s+/u', ' ', $node->textContent));
    }

    return array_values(array_filter($headings));
}

/** Karşılaştırma için düz metin: Markdown kaçışları ve büyük/küçük harf farkı yok sayılır. */
function plainText(string $text): string
{
    return mb_strtolower((string) preg_replace('/\s+/u', ' ', str_replace('\\', '', $text)));
}

it('serves a twin carrying the page headings for every sitemap address in all five languages', function () {
    $stock = PricingFixtures::module('stock', 'Stock', ['TRY' => ['monthly' => '100.00']]);
    PricingFixtures::plan('basic', 'Basic Plan', ['TRY' => ['monthly' => '1000.00', 'yearly' => '10000.00']], [$stock], featured: true);
    $this->seed(CmsSiteSeeder::class);
    $problems = [];
    $checked = 0;

    foreach (array_keys(config('locales.supported')) as $locale) {
        foreach (SitemapSource::cases() as $source) {
            foreach (app(SitemapBuilder::class)->entries($locale, $source) as $entry) {
                /** @var SitemapEntry $entry */
                $path = (string) parse_url($entry->loc, PHP_URL_PATH);
                $html = $this->get($path)->assertOk()->getContent();
                preg_match('/<link rel="alternate" type="text\/markdown"[^>]*href="([^"]+)"/', $html, $link);

                if ($link === []) {
                    $problems[] = "{$path}: no alternate link";

                    continue;
                }

                $response = $this->get((string) parse_url($link[1], PHP_URL_PATH));
                $checked++;

                if ($response->getStatusCode() !== 200) {
                    $problems[] = "{$path}: twin {$response->getStatusCode()}";

                    continue;
                }

                $twin = plainText($response->getContent());
                $missing = array_filter(mainHeadings($html), fn (string $heading): bool => ! str_contains($twin, plainText($heading)));

                if ($missing !== []) {
                    $problems[] = "{$path}: missing ".implode(' | ', $missing);
                }

                if (count(array_filter(explode("\n", $response->getContent()))) < 2) {
                    $problems[] = "{$path}: title only";
                }
            }
        }
    }

    expect($problems)->toBe([])->and($checked)->toBeGreaterThan(100);
});

it('keeps data blocks outside their window out of the twin', function () {
    $group = FaqGroup::factory()->create(['name' => PricingFixtures::all('Hidden Group')]);
    FaqItem::create(['group_id' => $group->getKey(), 'question' => PricingFixtures::all('Hidden question?'), 'answer' => PricingFixtures::all('<p>Hidden answer</p>')]);
    SiteFixtures::everywhere(PageKind::About, 'about', [['type' => 'faq', 'data' => ['group_id' => $group->getKey(), 'visible_from' => now()->addDay()->toDateTimeString()]]]);

    expect($this->get('/about.md')->assertOk()->getContent())->not->toContain('Hidden question?')->not->toContain('Hidden answer');
});

it('gives faq, plan and module data in the twin without leaking quote-only prices', function () {
    $stock = PricingFixtures::module('stock', 'Stock', ['TRY' => ['monthly' => '123.00']]);
    $quote = PricingFixtures::module('hr', 'Human Resources', ['TRY' => ['monthly' => '987.00']], purchasable: false);
    PricingFixtures::plan('basic', 'Basic Plan', ['TRY' => ['monthly' => '1000.00']], [$stock], featured: true);
    SiteFixtures::everywhere(PageKind::ModulesIndex, 'moduller');
    $profile = PricingFixtures::profile($quote, ['tr' => 'ik'], 'Human Resources');
    $group = FaqGroup::factory()->create(['name' => PricingFixtures::all('Group')]);
    FaqItem::create(['group_id' => $group->getKey(), 'question' => PricingFixtures::all('Real question?'), 'answer' => PricingFixtures::all('<p>Real <strong>answer</strong></p>')]);
    SiteFixtures::everywhere(PageKind::About, 'about', [
        ['type' => 'faq', 'data' => ['group_id' => $group->getKey()]],
        ['type' => 'plan_cards', 'data' => []],
        ['type' => 'module_grid', 'data' => ['show_prices' => true]],
    ]);

    $twin = $this->get('/about.md')->assertOk()->getContent();

    expect($twin)->toContain('### Real question?')->toContain('Real **answer**')
        ->toContain('### Basic Plan')->toContain('1.000,00')
        ->toContain('Stock')->toContain('123,00')->toContain('Human Resources')
        ->not->toContain('987')
        ->and($this->get('/moduller/ik.md')->assertOk()->getContent())->toContain('Human Resources')->not->toContain('987');
});

it('gives only title, intro and contact details for a contact form block', function () {
    $blocks = [['type' => 'contact_form', 'data' => ['title' => 'Write to us', 'intro' => 'We answer.', 'form_key' => 'contact', 'consent_version' => 'v9-internal']]];
    SiteFixtures::everywhere(PageKind::About, 'about', $blocks);

    expect($this->get('/about.md')->assertOk()->getContent())->toContain('Write to us')->toContain('We answer.')
        ->not->toContain('v9-internal')
        ->and(app(BlockRegistry::class)->searchText($blocks))->toContain('Write to us')->not->toContain('v9-internal')->not->toContain('contact');
});

it('lists posts on listing twins and gives no twin to thin listings', function () {
    $settings = app(SiteSettings::class);
    $settings->tag_min_posts_for_index = 2;
    $settings->save();
    BlogFixtures::index();
    $category = BlogFixtures::category('News');
    $empty = BlogFixtures::category('Empty');
    $tag = BlogFixtures::tag('Quiet');
    BlogFixtures::post('listed', now()->subDay(), $category, tags: [$tag]);

    $locs = fn (SitemapSource $source): array => array_map(fn (SitemapEntry $entry): string => (string) parse_url($entry->loc, PHP_URL_PATH), app(SitemapBuilder::class)->entries('tr', $source));
    [$categoryPath] = $locs(SitemapSource::Category);
    $index = (string) parse_url($locs(SitemapSource::Page)[0], PHP_URL_PATH);

    expect($locs(SitemapSource::Category))->toHaveCount(1)
        ->and($this->get(rtrim($categoryPath, '/').'.md')->assertOk()->getContent())->toContain('listed')
        ->and($this->get(rtrim($index, '/').'.md')->assertOk()->getContent())->toContain('listed')
        ->and($locs(SitemapSource::Tag))->toBe([])
        ->and($this->get('/blog/etiket/quiet.md')->getStatusCode())->toBe(404);
});

it('keeps the paragraph after a list apart from the last item', function () {
    expect(HtmlText::markdown('<ul><li>last item</li></ul><p>Next paragraph</p>'))->toBe("- last item\n\nNext paragraph");
});
