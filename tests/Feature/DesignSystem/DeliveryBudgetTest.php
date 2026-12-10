<?php

use App\Enums\Cms\PageKind;
use Tests\Feature\Site\Pricing\PricingFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Teslim bütçesi: derlenmiş varlıkların sıkıştırılmış boyu üst sınırı aşamaz ve bir sayfa kullanmadığı yüzeyin stilini indirmez.
| Ölçüm Vite manifestinden yapılır (`npm run build` gerekir); sıkıştırma düzeyi Nginx şablonundaki ile aynıdır.
*/

/** Bayt cinsinden üst sınırlar. */
/* 2.4 turu: baskı, yüksek karşıtlık, yeni bileşenler (form-note, segmented, number-stepper, bölüm düzeltmeleri) ortak paketi 36,7 KB'a taşıdı; yinelenen kural bulunmadı, pay en çok ~%3. */
/* 2.7 turu: geniş menü (sütunlar, öne çıkan kart), logo ızgarası ve çizgi yazılı hero ortak paketi 40,5 KB'a taşıdı. Yalnız haritalı girişin stilleri ayrı girişe alındı (`site-system-map`, ~1,4 KB); kalan artış menü ve bölüm kurallarıdır, yinelenen kural bulunmadı. */
const BUDGET_DS_CSS = 41 * 1024;
const BUDGET_DS_JS = 40 * 1024;
const BUDGET_PAGE_CSS = 50 * 1024;
const BUDGET_GZIP_LEVEL = 5;

/** @return array<string, array<string, mixed>> */
function buildManifest(): array
{
    $path = public_path('build/manifest.json');

    expect(is_file($path))->toBeTrue('Derleme manifesti yok: önce `npm run build` çalıştırın.');

    return json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
}

/** @return list<string> Girişin ve durağan içe aktarımlarının derlenmiş dosyaları. */
function entryFiles(array $manifest, string $entry): array
{
    expect($manifest)->toHaveKey($entry);

    $files = [$manifest[$entry]['file'], ...($manifest[$entry]['css'] ?? [])];

    foreach ($manifest[$entry]['imports'] ?? [] as $import) {
        $files = [...$files, ...entryFiles($manifest, $import)];
    }

    return array_values(array_unique($files));
}

function compressedBytes(array $files): int
{
    return array_sum(array_map(fn (string $file): int => strlen((string) gzencode((string) file_get_contents(public_path('build/'.$file)), BUDGET_GZIP_LEVEL)), $files));
}

it('keeps the shared stylesheet and script inside their compressed budgets', function (): void {
    $manifest = buildManifest();

    expect(compressedBytes(entryFiles($manifest, 'resources/css/entries/ds.css')))->toBeLessThanOrEqual(BUDGET_DS_CSS)
        ->and(compressedBytes(entryFiles($manifest, 'resources/js/entries/ds.js')))->toBeLessThanOrEqual(BUDGET_DS_JS);
});

it('keeps every page type under the total stylesheet budget', function (): void {
    $manifest = buildManifest();
    $shared = compressedBytes(entryFiles($manifest, 'resources/css/entries/ds.css'));
    $pages = array_filter(array_keys($manifest), fn (string $entry): bool => str_starts_with($entry, 'resources/css/entries/site-'));

    expect($pages)->not->toBeEmpty();

    foreach ($pages as $entry) {
        expect($shared + compressedBytes(entryFiles($manifest, $entry)))->toBeLessThan(BUDGET_PAGE_CSS, $entry);
    }
});

it('loads the catalog stylesheet only when a catalog block is drawn', function (): void {
    PricingFixtures::plan('pro', 'Pro', ['TRY' => ['monthly' => '100.00']]);
    SiteFixtures::page(PageKind::Standard, ['tr' => 'duz-yazi'], [['type' => 'rich_text', 'data' => ['body' => '<p>Metin</p>']]]);
    SiteFixtures::page(PageKind::Standard, ['tr' => 'planlar'], [['type' => 'plan_cards', 'data' => ['plan_codes' => ['pro']]]]);

    $plain = (string) $this->get('/duz-yazi/')->assertOk()->getContent();
    $catalog = (string) $this->get('/planlar/')->assertOk()->getContent();

    expect($plain)->toContain('Metin')->not->toContain('site-catalog')
        ->and($catalog)->toContain('site-catalog')
        ->and(preg_match_all('/<link rel="stylesheet" href="[^"]*site-catalog[^"]*"/', $catalog))->toBe(1);
});

it('compresses text assets in the server template', function (): void {
    $nginx = (string) file_get_contents(base_path('deploy/nginx/site.conf.example'));

    expect($nginx)->toMatch('/^\s*gzip on;/m')
        ->toMatch('/^\s*gzip_comp_level '.BUDGET_GZIP_LEVEL.';/m')
        ->toMatch('/gzip_types[^;]*\btext\/css\b[^;]*\bapplication\/javascript\b/s');
});

it('compresses text assets on the Apache path as well', function (): void {
    $htaccess = (string) file_get_contents(public_path('.htaccess'));

    expect($htaccess)->toMatch('/<IfModule mod_deflate\.c>.*AddOutputFilterByType DEFLATE[^\n]*\btext\/css\b[^\n]*\bapplication\/javascript\b/s');
});
