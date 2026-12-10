<?php

use App\Site\Rendering\Chrome\SearchSurfaces;
use App\Support\DesignSystem\Catalog\SpecimenLibrary;
use App\Support\DesignSystem\ComponentManifest;
use App\Support\DesignSystem\PlainText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Process;
use Tests\Support\ProjectFiles;

/* İkinci inceleme turu: bileşen sözleşmeleri (SSR) ve katalog davranışı için geri dönüş testleri. */

afterEach(fn () => Request::setTrustedHosts([]));

/** @param  list<array<string, mixed>>  $items */
function renderTabBar(array $items, array $more = []): string
{
    return Blade::render('<x-ui.tab-bar :items="$items" :more="$more" />', ['items' => $items, 'more' => $more]);
}

/** Verilen href'li `<a ...>` açılış etiketi. */
function anchorTag(string $html, string $href): string
{
    preg_match('#<a\b[^>]*href="'.preg_quote($href, '#').'"[^>]*>#s', $html, $found);

    return $found[0] ?? '';
}

it('highlights an active tab but marks only the current page with aria-current', function () {
    $html = renderTabBar([
        ['label' => 'Bir', 'href' => '/bir', 'active' => true, 'current' => false],
        ['label' => 'Iki', 'href' => '/iki', 'active' => true, 'current' => true],
        ['label' => 'Uc', 'href' => '/uc', 'active' => true],
        ['label' => 'Dort', 'href' => '/dort'],
    ]);

    expect(anchorTag($html, '/bir'))->toContain('data-active="true"')->not->toContain('aria-current')
        ->and(anchorTag($html, '/iki'))->toContain('data-active="true"')->toContain('aria-current="page"')
        ->and(anchorTag($html, '/uc'))->toContain('aria-current="page"')
        ->and(anchorTag($html, '/dort'))->not->toContain('data-active')->not->toContain('aria-current')
        ->and($html)->toContain(__('ds_navigation.current_section'));
});

it('keeps short tab names on one line and lets long names wrap between words', function () {
    $html = renderTabBar([
        ['label' => 'Rechnungen', 'href' => '/a'],
        ['label' => 'Sehr lange Bezeichnung', 'href' => '/b'],
    ]);

    expect($html)->toMatch('/ui-tabbar-label"\s+data-nowrap\s*>Rechnungen</')
        ->toMatch('/ui-tabbar-label"\s*>Sehr lange Bezeichnung</');
});

it('server-renders the collapsible table of contents closed', function () {
    $html = Blade::render('<x-ui.table-of-contents :items="[[\'id\' => \'a\', \'label\' => \'A\', \'level\' => 2]]" collapsible />');

    expect($html)->toMatch('/<details class="ui-toc-inner">/')->not->toContain('<details open');
});

it('decodes entities before building accessible names', function (string $blade) {
    $html = Blade::render($blade, ['label' => "Ar-Ge & Satış 'A'"]);

    expect($html)->not->toContain('&amp;amp;')->not->toContain('&amp;#039;');
})->with([
    'chip' => ['<x-ui.chip removable>{{ $label }}</x-ui.chip>'],
    'sortable column' => ['<table><tr><x-ui.table.head sort="none" href="#">{{ $label }}</x-ui.table.head></tr></table>'],
]);

it('reduces slot markup to plain text', function () {
    expect(PlainText::of("<span>A &amp; B</span>\n  &#039;C&#039;"))->toBe("A & B 'C'");
});

it('announces the new tab of an announcement link', function () {
    $newTab = Blade::render('<x-ui.announcement-bar text="Duyuru" href="https://example.org/x" target="_blank" />');
    $sameTab = Blade::render('<x-ui.announcement-bar text="Duyuru" href="/x" />');
    $hint = trim(strip_tags(Blade::render('<x-ui.external-hint />')));

    expect($hint)->not->toBe('')
        ->and($newTab)->toContain('target="_blank"')->toContain('rel="noopener noreferrer"')->toContain($hint)
        ->and($sameTab)->not->toContain('target=')->not->toContain($hint);
});

it('prints the upper footer area only when it has something to show', function () {
    expect(Blade::render('<x-ui.footer copyright="X" />'))->not->toContain('ui-footer-top')
        ->and(Blade::render('<x-ui.footer description="Aciklama" />'))->toContain('ui-footer-top')
        ->and(Blade::render('<x-ui.footer :columns="[[\'label\' => \'A\', \'items\' => []]]" />'))->toContain('ui-footer-top');
});

it('dispatches every event the manifest says a component emits', function () {
    $scripts = implode("\n", array_map(ProjectFiles::read(...), ProjectFiles::in(['resources/js'], ['js'])));
    $missing = [];
    $checked = 0;

    foreach (ComponentManifest::discover()->all() as $contract) {
        foreach ($contract->events as $event => $direction) {
            if ($direction === 'listens') {
                continue;
            }

            // Girdi ya tek olay adıdır ("chip-remove"), ya "window ad {…}" ya da yerel öğeden yayılan "öğe: ad, ad" biçimidir.
            $names = preg_match('/^\w+: (.+)$/', (string) $event, $native) === 1
                ? array_map(trim(...), explode(',', $native[1]))
                : [preg_match('/[a-z]+(?:[:-][a-z]+)+/', (string) $event, $found) === 1 ? $found[0] : (string) $event];

            foreach ($names as $name) {
                $checked++;

                if (preg_match('/(?:Event\(|dispatch\w*\(|emit\w*\()\s*[\'"]'.preg_quote($name, '/').'[\'"]/', $scripts) !== 1) {
                    $missing[] = $contract->name.' '.$name;
                }
            }
        }
    }

    expect($checked)->toBeGreaterThan(0)->and($missing)->toBe([]);
});

it('answers array query parameters of the catalog without an error', function (string $url) {
    loadStyleguideRoutes(debug: true, environment: 'production');

    $this->get($url)->assertOk();
})->with(['/_design?lang[]=x', '/_design/primitives?lang[a]=de', '/_design/components?q[]=x', '/_design/guidelines?lang[]=x']);

it('lists the on-this-page entries in specimen order', function (string $page) {
    loadStyleguideRoutes(debug: true, environment: 'production');

    $html = (string) $this->get('/_design/'.$page)->assertOk()->getContent();
    $toc = substr($html, (int) strpos($html, 'class="sg-aside"'));
    preg_match_all('/href="#([\w-]+)"/', $toc, $links);
    $ids = array_keys(app(SpecimenLibrary::class)->page($page));

    expect(array_values(array_intersect($links[1], $ids)))->toBe($ids);
})->with(['data', 'navigation', 'primitives', 'layout', 'sections']);

it('offers menu destinations in the command palette before anything is typed', function () {
    $items = [
        ['label' => 'Kok', 'href' => '/kok', 'icon' => null, 'children' => [['label' => 'Alt', 'href' => '/alt', 'icon' => null]]],
        ['label' => 'Genis', 'href' => null, 'groups' => [['label' => '', 'items' => [['label' => 'Grup', 'href' => '/grup', 'icon' => null]]]], 'links' => []],
        ['label' => 'Dis', 'href' => 'https://example.org/', 'external' => true],
        ['label' => 'Kok tekrar', 'href' => '/kok', 'icon' => null],
    ];
    $chrome = ['palette' => app(SearchSurfaces::class)->palette($items, 'tr')];

    $html = view('site.search.palette', ['chrome' => $chrome])->render();

    expect($html)->toContain(__('site_search.suggestions'))->toContain('role="option"')
        ->toContain('href="/kok"')->toContain('href="/alt"')->toContain('href="/grup"')
        ->not->toContain('href="https://example.org/"')->not->toContain('Kok tekrar');

    expect(app(SearchSurfaces::class)->emptyStateLinks($items))->toHaveCount(3);
});

it('runs the browser gate helpers with a fixed upstream and a sandboxed browser', function () {
    $script = <<<'JS'
        const gate = await import('./deploy/scripts/lighthouse-gate.mjs');
        console.log(JSON.stringify({
            target: gate.upstreamTarget('http://127.0.0.1:1116', '//evil.example/x?a=1'),
            local: gate.chromeFlags({}, 0),
            user: gate.chromeFlags({ CI: '1' }, 501),
            root: gate.chromeFlags({ CI: '1' }, 0),
        }));
        JS;

    $result = Process::path(base_path())->run(['node', '--input-type=module', '-e', $script]);
    $output = json_decode($result->output(), true);

    expect($result->successful())->toBeTrue($result->errorOutput())
        ->and($output['target'])->toBe(['protocol' => 'http:', 'hostname' => '127.0.0.1', 'port' => '1116', 'path' => '//evil.example/x?a=1'])
        ->and($output['local'])->not->toContain('--no-sandbox')
        ->and($output['user'])->not->toContain('--no-sandbox')
        ->and($output['root'])->toContain('--no-sandbox')
        ->and(json_decode(ProjectFiles::read('package.json'), true)['devDependencies'])->toHaveKey('chrome-launcher');
});
