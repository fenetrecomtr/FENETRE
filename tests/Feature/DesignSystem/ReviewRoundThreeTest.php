<?php

use App\Support\DesignSystem\Catalog\ComponentCatalog;
use App\Support\DesignSystem\Catalog\ComponentFamilies;
use App\Support\DesignSystem\Catalog\UsageSnippets;
use App\Support\DesignSystem\ComponentManifest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Tests\Architecture\LangCatalog;

/*
| Üçüncü inceleme turu, tasarım sistemi (G3): sütun başlığının adı, sürüm günlüğü, kopyalanabilir kullanım parçacıkları ve
| bileşen yönlendirmesi. Ölçüye bağlı maddeler (dokunma alanı, hizalama, telefon sütunları, sekme çubuğu) tarayıcı kapısındadır
| (`e2e/specs/43-ds-r3-system.spec.js`).
*/

/** @return list<string> Manifestteki bileşen aileleri. */
function roundThreeFamilies(): array
{
    return array_keys((new ComponentFamilies(ComponentManifest::discover()))->all());
}

it('names a comparison column by its plan and recommendation only', function (): void {
    $view = (string) $this->blade('<x-ui.section.pricing-compare title="Plans" :plans="$plans" :groups="$groups" />', [
        'plans' => [
            ['name' => 'Start', 'price' => '€ 19', 'period' => '/ month', 'summary' => 'Small teams.', 'cta' => ['label' => 'Choose Start', 'href' => '/a']],
            ['name' => 'Team', 'price' => '€ 49', 'featured' => true, 'summary' => 'Growing teams.', 'cta' => ['label' => 'Choose Team', 'href' => '/b']],
        ],
        'groups' => [['title' => 'Basics', 'rows' => [['label' => 'Users', 'values' => ['3', '15']]]]],
    ]);

    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="utf-8">'.$view);
    $xpath = new DOMXPath($document);
    $text = fn (string $query): array => array_map(
        fn (DOMNode $node): string => trim(preg_replace('/\s+/u', ' ', $node->textContent) ?? ''),
        iterator_to_array($xpath->query($query)),
    );

    expect($text('//thead//th[@scope="col"][contains(@class, "ui-pricing-compare-plan")]'))
        ->toBe(['Start', __('ds_sections_b.pricing_recommended').' Team'])
        ->and($xpath->query('//thead//th//a')->length)->toBe(0)
        ->and($xpath->query('//thead/tr[2]/td[contains(@class, "ui-pricing-compare-offer")]')->length)->toBe(2)
        ->and($xpath->query('//thead/tr[2]/td[2][@data-featured]//a[@href="/b"]')->length)->toBe(1)
        ->and($text('//thead/tr[2]/td[1]')[0])->toContain('€ 19')->toContain('/ month')->toContain('Small teams.')->toContain('Choose Start')
        ->and($xpath->query('//thead//th[@rowspan="2"]')->length)->toBe(1)
        ->and($xpath->query('//table[@data-plans="2"]')->length)->toBe(1);
});

it('prints the optional plan note under the price, outside the column header', function (): void {
    $view = (string) $this->blade('<x-ui.section.pricing-compare title="Plans" :plans="$plans" :groups="[]" />', [
        'plans' => [
            ['name' => 'Start', 'price' => '€ 19', 'period' => '/ month', 'note' => 'You save € 38 a year', 'summary' => 'Small teams.'],
            ['name' => 'Team', 'price' => '€ 49'],
        ],
    ]);

    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="utf-8">'.$view);
    $xpath = new DOMXPath($document);
    $notes = $xpath->query('//thead/tr[2]/td//span[contains(@class, "ui-pricing-compare-saving")]');

    expect($notes->length)->toBe(1)
        ->and(trim($notes->item(0)->textContent))->toBe('You save € 38 a year')
        ->and($xpath->query('//thead//th//span[contains(@class, "ui-pricing-compare-saving")]')->length)->toBe(0)
        ->and(strpos($view, 'You save'))->toBeGreaterThan(strpos($view, '/ month'))
        ->and(strpos($view, 'You save'))->toBeLessThan(strpos($view, 'Small teams.'));
});

it('binds the single version constant to both change logs', function (): void {
    foreach (LangCatalog::REQUIRED as $locale) {
        $log = trans('ds_catalog.rules.changelog', [], $locale);

        expect($log[0])->toStartWith(ComponentManifest::VERSION)
            ->and($log[1])->toStartWith((string) array_keys(ComponentManifest::RELEASES)[1]);
    }

    $notes = (string) file_get_contents(base_path('../docs/website-tasarim-sistemi.md'));
    preg_match_all('/^### (\d+\.\d+)/m', $notes, $headings);

    expect($headings[1][0])->toBe(ComponentManifest::VERSION)
        ->and($headings[1])->toContain('2.3');
})->skip(fn (): bool => ! is_file(base_path('../docs/website-tasarim-sistemi.md')), 'Yönetim notu yalnız geliştirme ağacındadır.');

it('has one usage snippet per component family that mentions every member', function (): void {
    $families = new ComponentFamilies(ComponentManifest::discover());
    $snippets = new UsageSnippets;
    $problems = [];

    foreach ($families->all() as $family => $members) {
        $code = $snippets->code($family);

        if ($code === null) {
            $problems[] = "{$family}: parçacık yok";

            continue;
        }

        foreach ($members as $member) {
            $name = $member->name;

            if (preg_match('/<'.preg_quote($name, '/').'(?=[\s\/>])/', $code) !== 1 && ! in_array($name, ['x-ui.floating.trigger'], true)) {
                $problems[] = "{$family}: {$name} geçmiyor";
            }
        }
    }

    $files = array_map(fn ($file): string => $file->getFilename(), File::files(resource_path('views/ds/snippets')));
    $expected = array_map(fn (string $family): string => ComponentFamilies::slug($family).'.blade.php', roundThreeFamilies());

    expect($problems)->toBe([])
        ->and($files)->toEqualCanonicalizing($expected);
});

it('keeps catalog scaffolding out of every snippet', function (): void {
    foreach (File::files(resource_path('views/ds/snippets')) as $file) {
        $code = $file->getContents();

        expect($code)
            ->not->toMatch('/(?<![\w-])sg-/', $file->getFilename())
            ->not->toContain('ds_styleguide')
            ->not->toContain('ds_catalog')
            ->not->toContain('styleguide')
            ->not->toContain('$')
            ->not->toMatch('/@(php|foreach|for|include|extends)\b/', $file->getFilename());
    }
});

it('renders every snippet standalone', function (): void {
    $snippets = new UsageSnippets;

    foreach (roundThreeFamilies() as $family) {
        $html = $snippets->render($family);

        expect(trim((string) $html))->not->toBe('', $family)
            ->and($html)->not->toContain('<x-ui.', $family);
    }
});

it('shows the snippet on every family page and draws it from the same file', function (): void {
    loadStyleguideRoutes(debug: true, environment: 'local');
    $snippets = new UsageSnippets;

    foreach (roundThreeFamilies() as $family) {
        $slug = ComponentFamilies::slug($family);
        $response = $this->get(route('design-system.component', ['family' => $slug]))->assertOk()->assertSee('id="snippet"', false);
        $response->assertSee(e($snippets->code($family)), false);

        if ($snippets->needsOwnPage($family)) {
            $response->assertDontSee('data-sg-snippet="'.$family.'"', false);
            $this->get(route('design-system.component', ['family' => $slug, 'view' => 'usage']))
                ->assertOk()->assertSee('data-sg-snippet="'.$family.'"', false)->assertSee('<h1', false);
        } else {
            $response->assertSee('data-sg-snippet="'.$family.'"', false);
        }
    }

    $this->get(route('design-system.component', ['family' => 'nope', 'view' => 'usage']))->assertNotFound();
});

it('states when to use a family once and labels the live example source', function (): void {
    loadStyleguideRoutes(debug: true, environment: 'local');
    app()->setLocale('en');

    $html = (string) $this->get(route('design-system.component', ['family' => 'button', 'lang' => 'en']))->assertOk()->getContent();
    $use = e(__('ds_catalog.families.button.use', [], 'en'));
    $body = substr($html, (int) strpos($html, '<h1'));

    expect(substr_count($body, $use))->toBe(1)
        ->and(trans('ds_catalog.page.code', [], 'en'))->toBe('Example Source Code')
        ->and(Lang::has('ds_catalog.page.usage', 'en', false))->toBeFalse();
});

it('tells confusable components apart in every language', function (string $locale): void {
    expect(array_keys(ComponentCatalog::ALTERNATIVES))->toContain('dialog', 'sheet', 'popover', 'alert', 'callout', 'toast', 'select', 'combobox', 'select-menu');

    foreach (ComponentCatalog::ALTERNATIVES as $family => $alternatives) {
        $key = 'ds_catalog.families.'.ComponentFamilies::langKey($family).'.avoid';

        expect(Lang::has($key, $locale, false))->toBeTrue($key);

        foreach (array_slice($alternatives, 0, 1) as $alternative) {
            expect(trans($key, [], $locale))->toContain('x-ui.'.$alternative);
        }
    }
})->with(LangCatalog::REQUIRED);

it('links the suggested alternatives on a confusable family page', function (): void {
    loadStyleguideRoutes(debug: true, environment: 'local');

    $this->get(route('design-system.component', ['family' => 'dialog']))
        ->assertOk()
        ->assertSee(__('ds_catalog.page.avoid'))
        ->assertSee(route('design-system.component', ['family' => 'sheet']), false)
        ->assertSee(route('design-system.component', ['family' => 'popover']), false);

    $this->get(route('design-system.component', ['family' => 'button']))->assertOk()->assertDontSee(__('ds_catalog.page.avoid'));
});
