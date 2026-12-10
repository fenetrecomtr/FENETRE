<?php

use App\Support\DesignSystem\ComponentContract;
use App\Support\DesignSystem\ComponentProp;
use App\Support\DesignSystem\ComponentStatus;
use App\Support\DesignSystem\Manifest\Data;
use App\Support\DesignSystem\Manifest\Sections;
use Illuminate\Support\Facades\Blade;

/*
| Veri ve section bileşenlerinin manifesti Blade ile birebir aynıdır (özellik adları, zorunluluk, düz varsayılanlar) ve
| bilinmeyen varyant sessizce yutulmaz.
*/

/**
 * Görünümün `@props` dizisi: ad => [zorunlu mu, varsayılan].
 *
 * @return array<string, array{bool, mixed}>
 */
function bladeDeclaredProps(ComponentContract $contract): array
{
    $source = (string) file_get_contents(resource_path('views/components/'.str_replace('.', '/', substr($contract->name, 2)).'.blade.php'));
    $source = (string) preg_replace('/\{\{--.*?--\}\}/s', '', $source);

    if (preg_match('/@props\((\[.*?\])\)\s*\n/s', $source, $match) !== 1) {
        return [];
    }

    $props = [];

    // İfade yalnız depodaki Blade dosyasının sabit dizisidir.
    foreach (eval('return '.$match[1].';') as $key => $value) {
        $props[is_int($key) ? $value : $key] = is_int($key) ? [true, null] : [false, $value];
    }

    return $props;
}

it('documents exactly the props each component declares', function () {
    foreach ([...Data::contracts(), ...Sections::contracts()] as $contract) {
        $declared = bladeDeclaredProps($contract);
        $documented = array_map(fn (ComponentProp $prop): string => $prop->name, $contract->props);

        expect(collect($documented)->sort()->values()->all())->toBe(collect(array_keys($declared))->sort()->values()->all(), $contract->name);

        foreach ($contract->props as $prop) {
            [$required, $default] = $declared[$prop->name];

            expect($prop->required)->toBe($required, "{$contract->name}: {$prop->name} required");

            if (! $required && $default === null) {
                expect($prop->default)->toBeNull("{$contract->name}: {$prop->name} default");
            }

            if (! $required && $default !== null) {
                // Sayısal seçenekler (stat.group.columns) manifestte metin listesidir.
                expect($prop->default)->toEqual(is_int($default) && $prop->type === 'enum' ? (string) $default : $default, "{$contract->name}: {$prop->name} default");
            }
        }
    }
});

it('covers every section component', function () {
    $documented = array_map(fn (ComponentContract $contract): string => $contract->name, Sections::contracts());

    foreach (glob(resource_path('views/components/ui/section/*.blade.php')) ?: [] as $file) {
        expect($documented)->toContain('x-ui.section.'.basename($file, '.blade.php'));
    }
});

it('marks the panel fed sections as stable', function () {
    $sections = collect(Sections::contracts())->keyBy(fn (ComponentContract $contract): string => $contract->name);

    foreach (['x-ui.section.case-study-strip', 'x-ui.section.team-roster'] as $name) {
        expect($sections[$name]->status)->toBe(ComponentStatus::Stable);
    }
});

it('refuses an unknown variant of a data or section component', function (string $template) {
    expect(fn () => Blade::render($template))->toThrow(Exception::class, 'unknown');
})->with([
    'card variant' => '<x-ui.card variant="glass">x</x-ui.card>',
    'table size' => '<x-ui.table size="xl">x</x-ui.table>',
    'tabs variant' => '<x-ui.tabs name="t" variant="boxed">x</x-ui.tabs>',
    'progress variant' => '<x-ui.progress variant="neon" />',
    'stat tone' => '<x-ui.stat label="a" value="1" tone="pink" />',
    'cta tone' => '<x-ui.section.cta-band title="a" tone="dark" />',
]);
