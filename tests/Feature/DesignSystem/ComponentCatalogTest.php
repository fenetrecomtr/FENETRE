<?php

use App\Http\Controllers\DesignSystem\PreviewController;
use App\Http\Controllers\DesignSystem\StyleguideController;
use App\Support\DesignSystem\Catalog\ComponentCatalog;
use App\Support\DesignSystem\Catalog\ComponentExamples;
use App\Support\DesignSystem\Catalog\ComponentFamilies;
use App\Support\DesignSystem\Catalog\ComponentUsage;
use App\Support\DesignSystem\Catalog\SpecimenLibrary;
use App\Support\DesignSystem\Catalog\UsageSnippets;
use App\Support\DesignSystem\ComponentContract;
use App\Support\DesignSystem\ComponentManifest;
use App\Support\DesignSystem\ComponentStatus;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Tests\Architecture\LangCatalog;
use Tests\Support\BladeProps;

/*
| Bileşen kataloğu bir belgedir ve belge sözleşmeden üretilir: manifest her bileşeni ve her @props adını taşır, her varyant ve boyut
| gerçekten derlenir, örneklerde anılan her bileşen sahnede vardır, durum bilgisi kullanımla tutarlıdır.
*/

/** @return array<string, ComponentContract> */
function catalogContracts(): array
{
    return ComponentManifest::discover()->all();
}

it('has a manifest contract for every component view', function (): void {
    expect(array_keys(catalogContracts()))->toEqualCanonicalizing(BladeProps::components());
});

it('documents exactly the @props of every component', function (): void {
    foreach (catalogContracts() as $name => $contract) {
        expect(array_map(fn ($prop): string => $prop->name, $contract->props))->toEqualCanonicalizing(BladeProps::of($name), $name);
    }
});

it('writes every contract text in all required languages', function (string $locale): void {
    $missing = [];

    foreach (catalogContracts() as $contract) {
        $keys = [
            'accessibility.'.$contract->key(),
            ...array_map(fn (string $slot): string => 'slots.'.$slot, $contract->slots),
            ...array_map(fn (string $action): string => 'keys.'.$action, array_values($contract->keyboard)),
            ...array_map(fn ($prop): string => 'props.'.$prop->name, $contract->props),
            ...array_map(fn (string $direction): string => 'directions.'.$direction, array_values($contract->events)),
        ];
        $family = ComponentFamilies::langKey(ComponentFamilies::of($contract->name));
        array_push($keys, "families.{$family}.use", "families.{$family}.do", "families.{$family}.dont");

        foreach ($keys as $key) {
            if (! Lang::has('ds_catalog.'.$key, $locale, false)) {
                $missing[] = $key;
            }
        }

        if (! Lang::has("ds_families.names.{$family}", $locale, false)) {
            $missing[] = "ds_families.names.{$family}";
        }
    }

    expect(array_values(array_unique($missing)))->toBe([]);
})->with(LangCatalog::REQUIRED);

it('has a matrix template for every component with a variant or size option', function (): void {
    $examples = app(ComponentExamples::class);
    $without = array_keys(array_filter(catalogContracts(), fn (ComponentContract $contract): bool => $examples->axes($contract) !== [] && ! $examples->hasTemplate($contract->name)));

    expect($without)->toBe([]);
});

it('renders every allowed variant and size with a labelled cell', function (string $name): void {
    $examples = app(ComponentExamples::class);
    $contract = catalogContracts()[$name];
    $axes = $examples->axes($contract);
    $cells = $examples->matrix($contract);

    expect($cells)->toHaveCount(array_product(array_map('count', $axes) ?: [0]));

    foreach ($cells as $cell) {
        expect(trim($cell['html']))->not->toBe('', $name.' '.$cell['label']);

        foreach (['variant', 'size'] as $axis) {
            if (isset($axes[$axis])) {
                expect($cell['label'])->toContain($axis.': ');
            }
        }
    }
})->with(fn (): array => array_keys(array_filter(
    ComponentManifest::discover()->all(),
    fn (ComponentContract $contract): bool => (new ComponentExamples)->axes($contract) !== [],
)));

it('renders the state matrix with real attributes for disabled, readonly and invalid', function (): void {
    $examples = app(ComponentExamples::class);
    $input = collect($examples->states(catalogContracts()['x-ui.input']))->keyBy('state');

    expect($input->keys()->all())->toBe(['default', 'hover', 'focus', 'disabled', 'readonly', 'invalid'])
        ->and($input['disabled']['html'])->toContain('disabled')
        ->and($input['readonly']['html'])->toContain('readonly')
        ->and($input['invalid']['html'])->toContain('aria-invalid="true"');

    foreach (catalogContracts() as $contract) {
        foreach ($examples->states($contract) as $cell) {
            expect(trim($cell['html']))->not->toBe('', $contract->name.' '.$cell['state']);
        }
    }
});

it('puts every component a specimen names onto its stage', function (): void {
    $specimens = app(SpecimenLibrary::class);
    $absent = [];

    foreach (array_keys(StyleguideController::PAGES) as $page) {
        foreach ($specimens->page($page) as $id => $specimen) {
            foreach ($specimen['names'] as $name) {
                // Sahnede etiket olarak ya da (sayfada tek kez basılabilen parçalarda) görünür adıyla bulunur.
                if (preg_match('/(<|&lt;)x-ui\.'.preg_quote($name, '/').'(?=[\s\/>&])/', $specimen['body']) !== 1) {
                    $absent[] = "{$page}/{$id}: x-ui.{$name}";
                }
            }
        }
    }

    expect($absent)->toBe([]);
});

it('reads every specimen of every page and keeps no hand written prop summary', function (): void {
    $specimens = app(SpecimenLibrary::class);

    foreach (array_keys(StyleguideController::PAGES) as $page) {
        $source = (string) file_get_contents(resource_path("views/ds/styleguide/{$page}.blade.php"));
        $parsed = $specimens->page($page);

        expect(count($parsed))->toBe(substr_count($source, '<x-ui.styleguide.specimen '), $page)
            ->and($source)->not->toMatch('/(?<![\w-])props="/');

        foreach (array_keys($parsed) as $id) {
            expect(Lang::has("ds_styleguide.groups.{$page}.{$id}"))->toBeTrue("{$page}/{$id}: içindekiler başlığı yok");
        }
    }
});

it('shows the very source of the live example as its code', function (): void {
    loadStyleguideRoutes(debug: true, environment: 'local');

    $code = (string) app(SpecimenLibrary::class)->code('data', 'pagination');

    expect($code)->toContain('<x-ui.pagination :current="4" :last="12"');

    $this->get('/_design/data')->assertOk()
        ->assertSee(e($code), false)
        ->assertSee('data-sg-props="x-ui.pagination"', false);
});

it('gives every family without a specimen a usage snippet to read instead', function (): void {
    $families = new ComponentFamilies(ComponentManifest::discover());
    $specimens = app(SpecimenLibrary::class);
    $snippets = app(UsageSnippets::class);
    $bare = [];

    foreach (array_keys($families->all()) as $family) {
        $names = array_map(fn (ComponentContract $member): string => $member->name, $families->members($family));

        if ($specimens->showing($names, array_keys(StyleguideController::PAGES)) === [] && $snippets->code($family) === null) {
            $bare[] = $family;
        }
    }

    expect($bare)->toBe([]);
});

it('serves a page for every component family', function (): void {
    loadStyleguideRoutes(debug: true, environment: 'local');
    $families = array_keys((new ComponentFamilies(ComponentManifest::discover()))->all());

    foreach ($families as $family) {
        $html = (string) $this->get('/_design/components/'.ComponentFamilies::slug($family))->assertOk()->getContent();

        // "Kodu Göster" bloklarındaki çeviri çağrıları kaynağın kendisidir; sayfanın kalanında çevrilmemiş anahtar olmaz.
        $visible = (string) preg_replace('/<pre\b.*?<\/pre>/s', '', $html);

        expect($html)->toContain('id="overview"')->toContain('id="anatomy"')
            ->and($visible)->not->toMatch('/>\s*ds_(catalog|styleguide)\.[\w.-]+/')->not->toMatch('/="ds_(catalog|styleguide)\.[\w.-]+"/');
    }

    $this->get('/_design/components/does-not-exist')->assertNotFound();
});

it('searches the component index without JavaScript', function (): void {
    loadStyleguideRoutes(debug: true, environment: 'local');

    $html = (string) $this->get('/_design/components?lang=en&q=pagination')->assertOk()->getContent();
    $visible = preg_match_all('/<li class="sg-index-item" data-sg-item="[^"]*"\s*>/', $html);
    $hidden = preg_match_all('/<li class="sg-index-item" data-sg-item="[^"]*"\s+hidden/', $html);

    expect($visible)->toBe(1)->and($hidden)->toBeGreaterThan(50);

    $this->get('/_design/components?q=qqqqzzzz')->assertOk()->assertSee(__('ds_catalog.search.empty'));
});

it('folds Turkish capital letters in the search', function (): void {
    app()->setLocale('tr');
    $rows = collect(app(ComponentCatalog::class)->index('İÇİNDE'));

    expect($rows->where('visible', true)->count())->toBeGreaterThan(0);
});

it('previews every section on its own at real width and in fixed frames', function (): void {
    loadStyleguideRoutes(debug: true, environment: 'local');

    foreach (array_keys(app(SpecimenLibrary::class)->page('sections')) as $section) {
        $this->get('/_design/preview/'.$section)->assertOk()
            ->assertSee('data-sg-preview="'.$section.'"', false)
            ->assertDontSee('sg-specimen', false);
    }

    foreach (PreviewController::WIDTHS as $width) {
        $this->get('/_design/preview/product?width='.$width)->assertOk()->assertSee('width="'.$width.'"', false);
    }

    $this->get('/_design/preview/product?width=999')->assertNotFound();
    $this->get('/_design/preview/nothing')->assertNotFound();
});

it('serves only the listed example images', function (): void {
    loadStyleguideRoutes(debug: true, environment: 'local');

    foreach (PreviewController::MEDIA as $name) {
        $this->get('/_design/media/'.$name.'.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        expect((string) file_get_contents(resource_path("views/ds/styleguide/media/{$name}.svg")))->not->toContain('<text')->not->toContain('<script');
    }

    $this->get('/_design/media/other.svg')->assertNotFound();
});

it('prints the writing rules, the checklist and the usage report', function (): void {
    loadStyleguideRoutes(debug: true, environment: 'local');

    $this->get('/_design/guidelines')->assertOk()
        ->assertSee('id="writing"', false)->assertSee('id="checklist"', false)->assertSee('id="deprecation"', false)
        ->assertSee('data-sg-usage="x-ui.button"', false);
});

it('keeps every component status in step with its use on product views', function (): void {
    $mismatched = collect(app(ComponentCatalog::class)->report())
        ->where('mismatch', true)
        ->map(fn (array $row): string => "{$row['name']}: {$row['status']->value}, {$row['count']}")
        ->values()->all();

    // Yedek bileşen kullanılmaya başladıysa kararlıya alınır; kararlı olup kullanılmayan yedeğe; kullanımdan kalkacak olan çağrılamaz.
    expect($mismatched)->toBe([]);
});

it('names a successor that exists for every deprecated component', function (): void {
    $broken = array_keys(array_filter(catalogContracts(), fn (ComponentContract $contract): bool => $contract->status === ComponentStatus::Deprecated
        && ! array_key_exists((string) $contract->successor, catalogContracts())));

    expect($broken)->toBe([]);
});

it('catches a deprecated component that a product view still calls', function (): void {
    $root = storage_path('framework/testing/usage-views-'.getmypid());
    try {
        File::ensureDirectoryExists($root.'/site');
        File::ensureDirectoryExists($root.'/components/ui');
        File::ensureDirectoryExists($root.'/ds/styleguide');
        File::put($root.'/site/page.blade.php', "{{-- <x-ui.ghost /> yorumdur --}}\n<x-ui.old-thing />");
        File::put($root.'/components/ui/old-thing.blade.php', '<x-ui.inner />');
        File::put($root.'/ds/styleguide/page.blade.php', '<x-ui.catalog-only />');

        $usage = new ComponentUsage($root);

        expect($usage->count('x-ui.old-thing'))->toBe(1)
            ->and($usage->count('x-ui.inner'))->toBe(1)
            ->and($usage->count('x-ui.ghost'))->toBe(0)
            ->and($usage->count('x-ui.catalog-only'))->toBe(0)
            ->and(ComponentCatalog::mismatches(ComponentStatus::Deprecated, $usage->count('x-ui.old-thing')))->toBeTrue()
            ->and(ComponentCatalog::mismatches(ComponentStatus::Reserve, 1))->toBeTrue()
            ->and(ComponentCatalog::mismatches(ComponentStatus::Stable, 0))->toBeTrue()
            ->and(ComponentCatalog::mismatches(ComponentStatus::Deprecated, 0))->toBeFalse();
    } finally {
        File::deleteDirectory($root);
    }

});

it('renders the long word fixture in every language', function (string $locale): void {
    loadStyleguideRoutes(debug: true, environment: 'local');

    $this->get('/_design/fixtures/long-words?lang='.$locale)->assertOk()->assertSee(__('ds_catalog.longwords.word', locale: $locale));
})->with(LangCatalog::REQUIRED);

it('compiles a specimen outside its page', function (): void {
    loadStyleguideRoutes(debug: true, environment: 'local');

    $html = app(SpecimenLibrary::class)->render('data', 'pagination', ['page' => 'data', 'langQuery' => [], 'pages' => StyleguideController::PAGES]);

    expect($html)->toContain('ui-pagination')->toContain('id="pagination"')->and(Blade::render('ok'))->toBe('ok');
});

it('links every table of contents entry to a specimen on its page', function (): void {
    foreach (array_keys(StyleguideController::PAGES) as $page) {
        $source = (string) file_get_contents(resource_path("views/ds/styleguide/{$page}.blade.php"));

        foreach (array_keys((array) trans('ds_styleguide.groups.'.$page)) as $id) {
            expect($source)->toContain('id="'.$id.'"');
        }
    }
});
