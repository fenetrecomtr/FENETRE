<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Plan;
use App\Settings\GeneralSettings;
use App\Support\Cms\SeedFingerprint;
use App\Support\Cms\SeedLegacy;
use App\Support\Cms\SeedMedia;
use App\Support\Cms\SeedPlanSummaries;
use App\Support\Media\MediaFolders;
use Database\Seeders\CmsSiteSeeder;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/*
| `site:seed-refresh`: yalnız eski tohum çıktısıyla birebir eşleşen görsel ve sayfa yenilenir; editörün yüklediği dosya ve
| dokunduğu sayfa olduğu gibi kalır; ikinci çalıştırmada yapılacak iş yoktur.
*/

beforeEach(function () {
    Storage::fake(config('media-library.disk_name'));
    $this->seed(CmsSiteSeeder::class);
});

/** Eski düzen tohum görseli ekler. */
function seedRefreshMedia(string $fileName, string $svg, string $collection, string $folder): Media
{
    $alt = array_fill_keys(array_keys(config('locales.supported')), 'alt');

    return app(SeedMedia::class)->library($fileName, $svg, $collection, $alt, 1200, 630, $folder);
}

function seedRefreshTranslation(PageKind $kind, string $locale): PageTranslation
{
    return Page::query()->where('key', $kind->value)->firstOrFail()->translations()->where('locale', $locale)->firstOrFail();
}

/** Eski ERP (İngilizce) tohum blokları. */
function seedRefreshOldErpBlocks(): array
{
    return json_decode((string) file_get_contents(base_path('tests/Fixtures/seed/legacy-erp-en.json')), true);
}

function seedRefreshContent(Media $media): string
{
    return (string) Storage::disk($media->disk)->get($media->refresh()->getPathRelativeToRoot());
}

it('replaces only files that are byte-identical to old seed output and is idempotent', function () {
    $screen = (string) file_get_contents(base_path('tests/Fixtures/seed/legacy-screen.svg'));
    $cover = (string) file_get_contents(base_path('tests/Fixtures/seed/legacy-cover.svg'));
    $hero = seedRefreshMedia('home-overview.svg', $screen, 'cms-pages', MediaFolders::GENERAL);
    $post = seedRefreshMedia('post-erp-and-crm.svg', $cover, 'cms-posts', MediaFolders::BLOG);
    $upload = seedRefreshMedia('crm-overview.svg', '<svg xmlns="http://www.w3.org/2000/svg"><rect/></svg>', 'cms-pages', MediaFolders::GENERAL);

    $this->artisan('site:seed-refresh')->assertSuccessful();
    expect(seedRefreshContent($hero))->toBe($screen);

    $this->artisan('site:seed-refresh', ['--apply' => true])->assertSuccessful();

    expect(seedRefreshContent($post))->not->toBe($cover)->not->toContain('#0f172a')
        ->and($post->getCustomProperty('folder'))->toBe('blog/erp-and-crm')
        ->and($post->file_name)->toStartWith('cover')
        ->and(seedRefreshContent($hero))->not->toBe($screen)
        ->and($hero->getCustomProperty('folder'))->toBe(MediaFolders::ERP_CRM)
        // Yeni tohum aynı adı kullandığı için çakışma sıra eki alır; var olan dosya ezilmez.
        ->and($hero->file_name)->toBe('home-hero-1.svg')
        ->and(seedRefreshContent($upload))->toBe('<svg xmlns="http://www.w3.org/2000/svg"><rect/></svg>')
        ->and($upload->getCustomProperty('folder'))->toBe(MediaFolders::GENERAL);

    $this->artisan('site:seed-refresh', ['--apply' => true])
        ->expectsOutputToContain(__('cms_seed_catalog.refresh.nothing'))
        ->assertSuccessful();
});

it('gives the home, ERP and CRM hero three different light scenes', function () {
    $svgs = Media::query()->whereIn('file_name', ['home-hero.svg', 'erp-hero.svg', 'crm-hero.svg'])->get()->map(fn (Media $media): string => seedRefreshContent($media));

    expect($svgs)->toHaveCount(3)
        ->and($svgs->unique())->toHaveCount(3)
        ->and($svgs->implode(''))->not->toContain('#0f172a"/><circle');

    foreach ($svgs as $svg) {
        expect(in_array(sha1($svg), SeedLegacy::ART, true))->toBeFalse();
    }
});

it('composes home, ERP and CRM from three different section sequences', function () {
    $sequences = array_map(
        fn (PageKind $kind): string => implode(',', array_column(seedRefreshTranslation($kind, 'en')->blocks, 'type')),
        [PageKind::Home, PageKind::ProductErp, PageKind::ProductCrm],
    );

    expect(array_unique($sequences))->toHaveCount(3);
});

it('recomposes an untouched old page and leaves an edited one alone', function () {
    $brand = app(GeneralSettings::class)->brand_name;
    $legacy = seedRefreshOldErpBlocks();
    $edited = $legacy;
    $edited[0]['data']['title'] .= ' edited';

    expect(SeedLegacy::PAGES['product_erp']['en'])->toContain(SeedFingerprint::of($legacy, $brand))
        ->not->toContain(SeedFingerprint::of($edited, $brand));

    seedRefreshTranslation(PageKind::ProductErp, 'en')->forceFill(['blocks' => $legacy])->save();
    seedRefreshTranslation(PageKind::ProductErp, 'de')->forceFill(['blocks' => $edited])->save();

    $this->artisan('site:seed-refresh', ['--apply' => true])->assertSuccessful();

    expect(array_column(seedRefreshTranslation(PageKind::ProductErp, 'en')->blocks, 'type')[2])->toBe('steps')
        ->and(seedRefreshTranslation(PageKind::ProductErp, 'de')->blocks[0]['data']['title'])->toEndWith(' edited');
});

it('fills only empty plan summaries in every language', function () {
    $plan = Plan::query()->create(['code' => 'business', 'name' => ['en' => 'Business'], 'description' => ['en' => 'Written by the editor.']]);

    app(SeedPlanSummaries::class)->fill(true);
    $plan->refresh();

    expect($plan->getTranslation('description', 'en', false))->toBe('Written by the editor.');

    foreach (['tr', 'de', 'fr', 'nl'] as $locale) {
        expect($plan->getTranslation('description', $locale, false))->toBe(trans('cms_seed_catalog.plans.business', [], $locale));
    }

    expect(app(SeedPlanSummaries::class)->fill(true))->toBe([]);
});

it('never seeds two sections of the same type back to back', function () {
    $repeats = [];

    foreach (PageTranslation::query()->get() as $translation) {
        $types = array_column($translation->blocks ?? [], 'type');

        for ($index = 1; $index < count($types); $index++) {
            if ($types[$index] === $types[$index - 1]) {
                $repeats[] = "{$translation->page_id}/{$translation->locale}: {$types[$index]}";
            }
        }
    }

    expect($repeats)->toBe([]);
});

it('reorders untouched home and ERP pages that still carry the adjacent split layout, keeping every block', function (PageKind $kind, int $from, int $to) {
    $expected = [];

    foreach (array_keys(config('locales.supported')) as $locale) {
        $translation = seedRefreshTranslation($kind, $locale);
        $blocks = $translation->blocks;
        $expected[$locale] = array_column($blocks, 'type');
        // Önceki tohum düzeni: aradaki blok iki görselli anlatımın yanından `$to` konumuna döner.
        $moved = array_splice($blocks, $from, 1);
        array_splice($blocks, $to, 0, $moved);
        $translation->update(['blocks' => $blocks]);

        expect(SeedLegacy::PAGES[$kind->value][$locale])->toContain(SeedFingerprint::of($blocks, app(GeneralSettings::class)->brand_name));
    }

    $this->artisan('site:seed-refresh', ['--apply' => true])->assertSuccessful();

    foreach ($expected as $locale => $types) {
        expect(array_column(seedRefreshTranslation($kind, $locale)->blocks, 'type'))->toBe($types);
    }

    $this->artisan('site:seed-refresh', ['--apply' => true])->expectsOutputToContain(__('cms_seed_catalog.refresh.nothing'))->assertSuccessful();
})->with([
    'home' => [PageKind::Home, 4, 5],
    'erp' => [PageKind::ProductErp, 4, 5],
]);

it('rewrites system page links left over from the prefixed default language and leaves every other link alone', function () {
    $translation = seedRefreshTranslation(PageKind::About, 'tr');
    $translation->forceFill(['blocks' => [
        ['type' => 'hero', 'data' => ['title' => 'Elle yazılmış /tr/iletisim', 'buttons' => [['label' => 'x', 'url' => '/tr/iletisim', 'style' => 'primary']]]],
        ['type' => 'rich_text', 'data' => ['body' => '<p><a href="/tr/fiyatlandirma/#plan">a</a> <a href="/tr/ozel-sayfa">b</a> <a href="/en/contact">c</a></p>']],
    ]])->save();

    $this->artisan('site:seed-refresh')->assertSuccessful();
    expect(seedRefreshTranslation(PageKind::About, 'tr')->blocks[0]['data']['buttons'][0]['url'])->toBe('/tr/iletisim');

    $this->artisan('site:seed-refresh', ['--apply' => true])->assertSuccessful();
    $blocks = seedRefreshTranslation(PageKind::About, 'tr')->blocks;

    expect($blocks[0]['data']['title'])->toBe('Elle yazılmış /tr/iletisim')
        ->and($blocks[0]['data']['buttons'][0]['url'])->toBe('/iletisim/')
        ->and($blocks[1]['data']['body'])->toContain('href="/fiyatlandirma/#plan"')
        ->toContain('href="/tr/ozel-sayfa"')
        ->toContain('href="/en/contact"');

    $this->artisan('site:seed-refresh', ['--apply' => true])->expectsOutputToContain(__('cms_seed_catalog.refresh.nothing'))->assertSuccessful();
});
