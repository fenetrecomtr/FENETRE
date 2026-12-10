<?php

use App\Support\Lang\LangFiles;
use App\Support\Lang\VendorLangAudit;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Lang;

// Filament paket çevirileri tr/fr/nl'de eksik kalan anahtarlar lang/vendor altında tamamlanır (ekran okuyucu metinleri dahil).
it('translates the Filament screen reader texts that upstream leaves out', function (string $locale) {
    foreach ([
        'filament-panels::global-search.field.instructions',
        'filament-panels::global-search.results_label',
        'filament-forms::components.select.required_description',
        'filament-forms::components.toggle_buttons.required_description',
        'filament-forms::components.repeater.reordering.position',
        'filament-tables::table.reordering.position',
    ] as $key) {
        expect(Lang::hasForLocale($key, $locale))->toBeTrue("{$locale}: {$key} çevrilmemiş");
    }
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('keeps the vendor translations of every supported locale complete', function () {
    expect(app(Kernel::class)->call('lang:check', ['--vendor' => true, '--no-scan' => true]))->toBe(0);
});

it('reports vendor keys that neither the package nor lang/vendor provides', function () {
    $files = new Filesystem;
    $root = sys_get_temp_dir().'/vendor-lang-'.bin2hex(random_bytes(6));
    $files->ensureDirectoryExists("{$root}/packages/demo/lang/en");
    $files->ensureDirectoryExists("{$root}/packages/demo/lang/tr");
    $files->ensureDirectoryExists("{$root}/lang/vendor/demo-ns/tr");
    $files->put("{$root}/packages/demo/lang/en/messages.php", "<?php return ['a' => 'A', 'nested' => ['b' => 'B', 'c' => 'C']];");
    $files->put("{$root}/packages/demo/lang/tr/messages.php", "<?php return ['a' => 'A'];");
    $files->put("{$root}/lang/vendor/demo-ns/tr/messages.php", "<?php return ['nested' => ['b' => 'B']];");

    $audit = new VendorLangAudit(['demo-ns' => "{$root}/packages/demo/lang", 'other' => '/elsewhere/lang'], "{$root}/lang/vendor", "{$root}/packages");
    $issues = $audit->run(['en', 'tr']);

    $files->deleteDirectory($root);

    expect($issues)->toHaveCount(1)
        ->and($issues[0])->toMatchArray([
            'type' => VendorLangAudit::MISSING_VENDOR_KEY,
            'locale' => 'tr',
            'group' => 'demo-ns::messages',
            'key' => 'nested.c',
        ]);
});

it('does not mistake lang/vendor for a locale directory', function () {
    expect((new LangFiles)->localeDirectories())->not->toContain(LangFiles::VENDOR_DIRECTORY);
});

// "&" yerine sözcük: "Oluştur ve Yeni Oluştur" ve karşılıkları her dilde, her üç yerde (sayfa, modal, seçim alanı).
it('words the create-another buttons without an ampersand in every locale', function (string $locale) {
    foreach ([
        'filament-panels::resources/pages/create-record.form.actions.create_another.label',
        'filament-actions::create.single.modal.actions.create_another.label',
        'filament-forms::components.select.actions.create_option.modal.actions.create_another.label',
    ] as $key) {
        expect(Lang::hasForLocale($key, $locale))->toBeTrue("{$locale}: {$key} çevrilmemiş")
            ->and(Lang::get($key, [], $locale, false))->not->toContain('&');
    }
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('uses the exact Turkish create-another label', function () {
    expect(__('filament-panels::resources/pages/create-record.form.actions.create_another.label', [], 'tr'))->toBe('Oluştur ve Yeni Oluştur');
});

// Başlıklar küçük harfle başlamaz (Inter'de "l" büyük "I" gibi görünür); dosya adı etiketi "llms" yerine "LLMs" yazılır.
it('writes the llms labels in capitals in every locale', function (string $locale) {
    foreach (['seo.settings.tabs.llms', 'seo.settings.fields.llms_summary'] as $key) {
        expect(Lang::hasForLocale($key, $locale))->toBeTrue("{$locale}: {$key} çevrilmemiş")
            ->and(Lang::get($key, [], $locale, false))->toContain('LLMs')->not->toStartWith('llms');
    }
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('gives the saved filter dialog action-specific submit labels instead of the generic "Submit"', function (string $locale) {
    foreach (['save_submit', 'apply_submit', 'delete_submit'] as $key) {
        expect(Lang::hasForLocale("filters.{$key}", $locale))->toBeTrue("{$locale}: filters.{$key} çevrilmemiş");
    }
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('words the saved filter save button exactly in Turkish', function () {
    expect(__('filters.save_submit', [], 'tr'))->toBe('Kaydet');
});
