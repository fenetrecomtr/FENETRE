<?php

use Illuminate\Support\Arr;
use Tests\Architecture\LangCatalog;

/*
| Çok dilli yapı (kural: 5 dil tr, en, de, fr, nl): tüm dillerde aynı grup dosyaları, aynı anahtarlar, aynı yer tutucular
| ve boş olmayan metinler bulunur. Kaynak dil `config('locales.source')`'dır; diğerleri onunla karşılaştırılır.
*/

it('supports at least the five required languages', function () {
    expect(LangCatalog::locales())->toContain(...LangCatalog::REQUIRED)
        ->and(config('locales.source'))->toBe('tr');
});

it('keeps every configured language inside the checked set, so a newly added language cannot skip the parity tests', function () {
    expect(array_values(array_diff(LangCatalog::locales(), LangCatalog::REQUIRED)))->toBe([], 'Yeni dil: LangCatalog::REQUIRED listesine ekleyin; eşlik testleri onu da denetlesin');
});

it('has the same group files in every language', function (string $locale) {
    $source = array_keys(LangCatalog::groups(config('locales.source')));
    $target = array_keys(LangCatalog::groups($locale));

    expect(array_values(array_diff($source, $target)))->toBe([], "{$locale}: eksik grup dosyası")
        ->and(array_values(array_diff($target, $source)))->toBe([], "{$locale}: kaynak dilde olmayan fazla grup dosyası");
})->with(fn () => LangCatalog::REQUIRED);

it('has exactly the same keys in every language', function (string $locale) {
    $source = array_keys(LangCatalog::entries(config('locales.source')));
    $target = array_keys(LangCatalog::entries($locale));

    expect(array_slice(array_values(array_diff($source, $target)), 0, 10))->toBe([], "{$locale}: eksik anahtarlar")
        ->and(array_slice(array_values(array_diff($target, $source)), 0, 10))->toBe([], "{$locale}: fazla anahtarlar");
})->with(fn () => LangCatalog::REQUIRED);

it('keeps the placeholders identical to the source language', function (string $locale) {
    $source = LangCatalog::entries(config('locales.source'));
    $target = LangCatalog::entries($locale);
    $mismatches = [];

    foreach ($source as $key => $text) {
        if (is_string($text) && is_string($target[$key] ?? null) && LangCatalog::placeholders($text) !== LangCatalog::placeholders($target[$key])) {
            $mismatches[] = $key;
        }
    }

    expect(array_slice($mismatches, 0, 10))->toBe([], "{$locale}: yer tutucu uyumsuzluğu");
})->with(fn () => LangCatalog::REQUIRED);

it('has no empty translation in any language', function (string $locale) {
    $empty = array_keys(array_filter(LangCatalog::entries($locale), fn (mixed $value): bool => is_string($value) && trim($value) === ''));
    $emptyJson = array_keys(array_filter(LangCatalog::json($locale), fn (mixed $value): bool => trim((string) $value) === ''));

    expect(array_slice($empty, 0, 10))->toBe([], "{$locale}: boş çeviri")
        ->and($emptyJson)->toBe([], "{$locale}: JSON'da boş çeviri");
})->with(fn () => LangCatalog::REQUIRED);

it('has the same JSON translation keys and placeholders in every language', function (string $locale) {
    $source = LangCatalog::json(config('locales.source'));
    $target = LangCatalog::json($locale);

    expect(array_keys($source))->toEqualCanonicalizing(array_keys($target));

    foreach ($source as $key => $text) {
        expect(LangCatalog::placeholders($target[$key]))->toBe(LangCatalog::placeholders($text), "{$locale}: {$key}");
    }
})->with(fn () => LangCatalog::REQUIRED);

it('keeps vendor overrides non-empty and placeholder-compatible with the package original', function () {
    $checked = 0;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('lang/vendor'), FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        // Yol: lang/vendor/{paket}/{dil}/{dosya yolu}; çeviri alanı `filament-actions` ise kaynak `vendor/filament/actions`,
        // çeviri alanı `filament` ise `vendor/filament/support`, `filament-panels` ise `vendor/filament/filament` olur.
        if (! preg_match('#lang/vendor/([\w-]+)/(\w+)/(.+\.php)$#', str_replace('\\', '/', $file->getPathname()), $parts)) {
            continue;
        }

        [, $package, , $relative] = $parts;
        $vendorDirectory = match ($package) {
            'filament' => 'support',
            'filament-panels' => 'filament',
            default => substr($package, strlen('filament-')),
        };
        $original = base_path("vendor/filament/{$vendorDirectory}/resources/lang/en/{$relative}");
        $override = (array) require $file->getPathname();

        // Kaynağı bulunamayan geçersiz kılma sessizce atlanmaz: yer tutucu denetimi yapılamayan dosya hatadır.
        expect(is_file($original))->toBeTrue("{$file->getPathname()}: paket özgün çevirisi bulunamadı ({$original})");
        $source = (array) require $original;

        foreach (Arr::dot($override) as $key => $text) {
            expect(trim((string) $text))->not->toBe('', "{$file->getPathname()}: {$key} boş");

            if (is_string(Arr::get($source, $key))) {
                expect(LangCatalog::placeholders((string) $text))->toBe(LangCatalog::placeholders(Arr::get($source, $key)), "{$file->getPathname()}: {$key}");
                $checked++;
            }
        }
    }

    expect($checked)->toBeGreaterThan(0);
})->skip(fn () => ! is_dir(base_path('lang/vendor')), 'Paket çeviri geçersiz kılması yok.');

it('writes no language file that returns something other than an array of text', function (string $locale) {
    foreach (LangCatalog::entries($locale) as $key => $value) {
        expect(is_string($value) || is_int($value) || is_bool($value) || $value === null)->toBeTrue("{$locale}: {$key} metin değil");
    }
})->with(fn () => LangCatalog::REQUIRED);
