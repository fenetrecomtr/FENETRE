<?php

use App\Support\DesignSystem\ComponentManifest;
use App\Support\DesignSystem\ErrorSummary;
use App\Support\DesignSystem\Manifest\Forms;
use App\Support\DesignSystem\Manifest\Primitives;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\Support\ProjectFiles;

/*
| Temel ve form bileşenlerinin sözleşmesi: manifest-@props eşliği, hata özeti verisi, POST formlarında özet zorunluluğu, seçim denetimi
| dokunma hedefi, captcha işaretlemesi, yazar satırında tek ad ve dile duyarlı baş harfler.
*/

/** Bileşenin `@props` adları (Blade dosyasından). @return list<string> */
function bladeProps(string $component): array
{
    $path = resource_path('views/components/ui/'.str_replace('.', '/', substr($component, 5)));
    $source = (string) file_get_contents(is_file($path.'.blade.php') ? $path.'.blade.php' : $path.'/index.blade.php');

    if (preg_match('/^@props\(\[(.*?)\]\)/ms', $source, $match) !== 1) {
        return [];
    }

    // Anahtarlı (`'a' => varsayılan`) ve anahtarsız (`'a'`, zorunlu) girdiler; varsayılan değerlerdeki metinler sayılmaz.
    $entries = preg_split('/,(?![^\[\]]*\])/', (string) preg_replace('#//[^\n]*#', '', $match[1])) ?: [];

    return array_values(array_filter(array_map(
        fn (string $entry): ?string => preg_match("/^\s*'([A-Za-z]+)'/", $entry, $name) === 1 ? $name[1] : null,
        $entries,
    )));
}

it('documents exactly the declared props of every primitive and form component', function () {
    $manifest = ComponentManifest::discover();
    $names = array_merge(
        array_map(fn ($contract) => $contract->name, Primitives::contracts()),
        array_map(fn ($contract) => $contract->name, Forms::contracts()),
    );

    expect($names)->toContain('x-ui.error-summary', 'x-ui.file-upload', 'x-ui.attachment', 'x-ui.message-thread', 'x-ui.character-count', 'x-ui.rating', 'x-ui.empty-state');

    foreach ($names as $name) {
        $documented = array_map(fn ($prop) => $prop->name, $manifest->find($name)->props);
        $declared = bladeProps($name);
        sort($documented);
        sort($declared);

        expect($documented)->toBe($declared, $name);
    }
});

it('orders summary rows like the fields, keeps general messages first and links array errors to their field', function () {
    $errors = (new ViewErrorBag)->put('default', new MessageBag([
        'attachments.1' => ['Dosya büyük.'],
        'email' => ['E-posta gerekli.', 'İkinci ileti.'],
        'name' => ['Ad gerekli.'],
        'form' => ['Çok hızlı.'],
    ]));

    expect(ErrorSummary::entries($errors, ['name' => 'f-name', 'email' => 'f-email', 'attachments' => 'f-files']))->toBe([
        ['id' => null, 'message' => 'Çok hızlı.'],
        ['id' => 'f-name', 'message' => 'Ad gerekli.'],
        ['id' => 'f-email', 'message' => 'E-posta gerekli.'],
        ['id' => 'f-files', 'message' => 'Dosya büyük.'],
    ])->and(ErrorSummary::entries(null, []))->toBe([]);
});

it('prefixes the title of a failed page in every language', function (string $locale, string $prefix) {
    expect(ErrorSummary::pageTitle('X', $locale))->toBe($prefix.' X');
})->with([['tr', 'Hata:'], ['en', 'Error:'], ['de', 'Fehler:'], ['fr', "Erreur\u{00A0}:"], ['nl', 'Fout:']]);

it('puts an error summary into every public POST form view', function () {
    // Özet gerektirmeyen formlar: doğrulanacak alan yok (tek düğmeli onay/eylem) ya da yalnız parçanın kendisi.
    $exempt = [
        'resources/views/billing/checkout/pay.blade.php' => 'tek düğmeli ödeme başlatma',
        'resources/views/billing/checkout/return.blade.php' => 'tek düğmeli ödemeyi yeniden deneme',
        'resources/views/billing/portal/partials/subscription-card.blade.php' => 'özet sayfa başındaki flaş parçasındadır',
        'resources/views/billing/portal/partials/logout.blade.php' => 'tek düğmeli çıkış',
    ];
    $files = ProjectFiles::in(['resources/views/billing', 'resources/views/site/forms', 'resources/views/support', 'resources/views/livewire/support'], ['php']);
    $missing = [];
    $forms = 0;

    foreach ($files as $file) {
        $source = (string) preg_replace('/\{\{--.*?--\}\}/s', '', ProjectFiles::read($file));

        // `x-ui.form` varsayılan olarak POST'tur; yalnız `method="get"` açıkça verilmiş formlar (arama, süzgeç) kapsam dışıdır.
        $postsForm = preg_match('/<x-ui\.form\b(?![^>]*method="get")/is', $source) === 1 || preg_match('/<form\b[^>]*(method="post"|wire:submit)/is', $source) === 1;

        if (! $postsForm) {
            continue;
        }

        $forms++;

        if (! isset($exempt[$file]) && ! str_contains($source, '<x-ui.error-summary') && ! str_contains($source, 'billing.portal.partials.flash')) {
            $missing[] = $file;
        }
    }

    expect($forms)->toBeGreaterThan(5)
        ->and($missing)->toBe([], 'Hata özeti olmayan POST formu: '.implode(', ', $missing));
});

it('keeps the own hit area only on unlabelled choice controls', function () {
    $labelled = Blade::render('<x-ui.checkbox name="a" label="Bir" /><x-ui.radio name="b">İki</x-ui.radio><x-ui.switch name="c" label="Üç" />');
    $bare = Blade::render('<x-ui.checkbox name="a" aria-label="Bir" />');

    expect($labelled)->not->toContain('hit-area')
        ->and(substr_count($labelled, 'class="ui-choice'))->toBeGreaterThanOrEqual(3)
        ->and($bare)->toContain('hit-area');
});

it('renders the captcha in both modes with theme, language and a hidden load error', function () {
    app()->setLocale('fr');

    $auto = Blade::render('<x-ui.captcha site-key="k" script-url="https://example.test/api.js" />');
    $explicit = Blade::render('<x-ui.captcha mode="explicit" site-key="k" script-url="https://example.test/api.js" />');

    foreach ([$auto, $explicit] as $html) {
        expect($html)->toContain('data-theme="light"')->toContain('data-language="fr"')->toContain('data-captcha-error')
            ->toContain(e(__('ds_primitives.captcha_load_error')));
    }

    expect($auto)->toContain('class="cf-turnstile" data-sitekey="k"')
        ->and($explicit)->toContain('data-turnstile')->toContain('wire:ignore')->not->toContain('<script');
});

it('names the author once in a byline and capitalises Turkish initials', function () {
    app()->setLocale('tr');

    $html = Blade::render('<x-ui.byline name="ilkay ışık" />');
    $avatar = Blade::render('<x-ui.avatar name="ilkay ışık" />');

    expect($html)->toContain('aria-hidden="true"')
        ->and($html)->not->toContain('aria-label="ilkay ışık"')->not->toContain('alt="ilkay ışık"')
        ->and(substr_count(strip_tags($html), 'ilkay ışık'))->toBe(1)
        ->and($avatar)->toContain('İI');
});

it('gives the three empty state recipes their own icon, and announces only the error one', function () {
    $render = fn (string $recipe): string => Blade::render('<x-ui.empty-state :recipe="$recipe" title="T" />', ['recipe' => $recipe]);

    expect($render('first-use'))->toContain('data-recipe="first-use"')->not->toContain('role="alert"')
        ->and($render('no-results'))->toContain('data-recipe="no-results"')->not->toContain('role="alert"')
        ->and($render('error'))->toContain('data-recipe="error"')->toContain('role="alert"');
});

it('marks a busy Livewire button without swapping its content', function () {
    $html = Blade::render('<x-ui.button type="submit" loading-target="save">Kaydet</x-ui.button>');

    expect($html)->toContain('wire:target="save"')->toContain('wire:loading.class="is-busy"')->toContain('wire:loading.attr="aria-busy"')->toContain('Kaydet');
});
