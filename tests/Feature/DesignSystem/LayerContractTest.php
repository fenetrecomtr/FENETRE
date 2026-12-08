<?php

use App\Support\DesignSystem\ComponentManifest;
use App\Support\DesignSystem\Manifest\Navigation;
use App\Support\DesignSystem\Manifest\Overlays;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;
use Tests\Support\BladeProps;

/* Katman ve gezinme bileşenleri: manifest = @props, satır içi varyant listesi yok, SSR erişilebilirlik sözleşmesi. */

it('documents exactly the props of every layer and navigation component', function (): void {
    foreach ([...Overlays::contracts(), ...Navigation::contracts()] as $contract) {
        $documented = array_map(fn ($prop): string => $prop->name, $contract->props);

        expect($documented)->toEqualCanonicalizing(BladeProps::of($contract->name), $contract->name)
            ->and($contract->accessibility('tr'))->not->toBe('')->not->toStartWith('ds_catalog.')
            ->and($contract->since)->toMatch('/^\d+\.\d+$/');
    }

    expect(ComponentManifest::discover()->find('x-ui.toaster'))->not->toBeNull();
});

it('keeps no inline variant list in layer and navigation views', function (): void {
    foreach ([...Overlays::contracts(), ...Navigation::contracts()] as $contract) {
        $source = file_get_contents(resource_path('views/components/'.str_replace('.', '/', substr($contract->name, 2)).'.blade.php'));

        expect($source)->not->toMatch('/in_array\(\$(variant|size|side|placement|align|popup)\b/', $contract->name);
    }
});

it('turns an unknown layer option into an error', function (string $blade): void {
    expect(fn () => Blade::render($blade))->toThrow(ViewException::class, 'unknown');
})->with([
    'dialog size' => ['<x-ui.dialog id="d" size="xl">x</x-ui.dialog>'],
    'sheet side' => ['<x-ui.dialog id="d" side="start">x</x-ui.dialog>'],
    'tooltip placement' => ['<x-ui.tooltip text="t" placement="start">x</x-ui.tooltip>'],
    'toast variant' => ['<x-ui.toast variant="danger" title="t" />'],
    'footer variant' => ['<x-ui.footer variant="thin" />'],
]);

it('prints two persistent empty live regions with the toaster', function (): void {
    $html = Blade::render('<x-ui.toaster />');

    expect($html)->toContain('data-ui-toast-live="polite"')
        ->toContain('data-ui-toast-live="assertive"')
        ->toContain('aria-keyshortcuts="F8"')
        ->toMatch('/data-ui-toast-live="polite"[^>]*><\/div>/')
        ->toMatch('/data-ui-toast-live="assertive"[^>]*><\/div>/');
});

it('keeps the toast card silent and links its action safely', function (): void {
    $html = Blade::render('<x-ui.toast variant="destructive" title="t" :action="[\'label\' => \'Geri Al\', \'href\' => \'javascript:alert(1)\']" />');

    expect($html)->not->toContain('role="alert"')->not->toContain('role="status"')
        ->not->toContain('javascript:')
        ->toContain('data-ui-toast-action');
});

it('gives each sidebar its own landmark name', function (): void {
    expect(Blade::render('<x-ui.sidebar label="Belgeler" />'))->toContain('aria-label="Belgeler"')
        ->and(Blade::render('<x-ui.sidebar />'))->toContain('aria-label="'.__('ds_navigation.sidebar_navigation').'"');
});

it('puts the badge after the tab label with a spoken unit', function (): void {
    $html = Blade::render('<x-ui.tab-bar :items="[[\'label\' => \'Destek\', \'href\' => \'/s\', \'badge\' => 3]]" />');

    expect(strpos($html, 'ui-tabbar-label'))->toBeLessThan(strpos($html, 'ui-tabbar-badge'))
        ->and($html)->toContain(trans_choice('ds_navigation.badge_unit', 3));
});

it('offers a slim footer with the bottom strip only', function (): void {
    $html = Blade::render('<x-ui.footer variant="slim" copyright="c" :columns="[[\'label\' => \'k\', \'items\' => []]]" />');

    expect($html)->toContain('data-variant="slim"')->not->toContain('ui-footer-top');
});
