<?php

use App\Support\Lang\LangAudit;
use App\Support\Lang\LangFiles;
use App\Support\Lang\Locales;
use Illuminate\Support\Arr;
use Symfony\Component\Finder\Finder;

// Diller yalnızca config/locales.php'den okunur; lang/ klasörü bu listeyle birebir örtüşür.
it('keeps the language directories in line with the configured locales', function () {
    expect((new LangFiles)->localeDirectories())->toEqual(collect(Locales::codes())->sort()->values()->all())
        ->and(Locales::codes())->toContain(Locales::default(), Locales::source(), Locales::fallback());
});

// Yeni lang/*.php dosyaları otomatik taranır: her dosya kaynak dilde ve diğer dillerde aynı anahtarlara sahip olmalı.
it('keeps every language file in sync with the source locale', function () {
    $files = array_map(fn (string $path): string => basename($path, '.php'), glob(lang_path(Locales::source().'/*.php')));

    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        $reference = array_keys(Arr::dot(require lang_path(Locales::source()."/{$file}.php")));

        foreach (Locales::translated() as $locale) {
            expect(is_file(lang_path("{$locale}/{$file}.php")))->toBeTrue("{$locale}/{$file}.php eksik");

            $keys = array_keys(Arr::dot(require lang_path("{$locale}/{$file}.php")));
            expect($keys)->toEqual($reference, "{$locale}/{$file}.php anahtarları tr ile aynı olmalı");
        }
    }
});

/** Verilen dizinlerdeki PHP/Blade dosyalarında desene uyan dosyaların proje köküne göre yolları. */
function filesMatching(array $directories, string $pattern, array $excludedDirectories = []): array
{
    $finder = Finder::create()->files()->in(array_map(fn (string $dir): string => base_path($dir), $directories))->ignoreUnreadableDirs();

    foreach ($excludedDirectories as $excluded) {
        $finder->exclude($excluded);
    }

    $hits = [];

    foreach ($finder as $file) {
        if (preg_match($pattern, (string) file_get_contents($file->getPathname())) === 1) {
            $hits[] = str_replace(base_path().'/', '', $file->getPathname());
        }
    }

    return $hits;
}

// Yerel kodları yan yana tırnaklı dizilmiş (['tr', 'en', ...]) hiçbir uygulama dosyası olmamalı.
it('does not hardcode the list of locales in application code', function () {
    $codes = implode('|', array_map('preg_quote', Locales::codes()));

    expect(filesMatching(['app', 'resources', 'routes', 'database'], "/[\[(]\s*['\"](?:{$codes})['\"]\s*,\s*['\"](?:{$codes})['\"]/"))->toBe([]);
});

// Tek istisna: ilk kurulum varsayılanları database/settings migration'larında durur ve panelden düzenlenir.
it('contains no hardcoded brand or domain in application code', function () {
    expect(filesMatching(['app', 'resources', 'config', 'routes', 'database', 'lang'], '/fenetre/i', excludedDirectories: ['settings']))->toBe([]);
});

it('resolves missing translations through the documented fallback chain', function () {
    // Zincir: kullanıcı dili -> yedek dil (varsayılan: kaynak dil tr) -> anahtarın kendisi.
    expect(app()->getFallbackLocale())->toBe(Locales::fallback())
        ->and(__('settings.general.title', [], 'xx'))->toBe(__('settings.general.title', [], Locales::fallback()))
        ->and(__('nonexistent.key', [], 'en'))->toBe('nonexistent.key');
});

// Framework çevirileri (auth, pagination, passwords, validation) her dilde bulunur ve anahtar olarak dönmez.
it('translates the framework messages in every supported locale', function () {
    foreach (Locales::codes() as $locale) {
        foreach (['auth.failed', 'auth.password', 'auth.throttle', 'pagination.next', 'pagination.previous', 'passwords.reset', 'passwords.sent', 'passwords.user', 'validation.required', 'validation.email', 'validation.min.string', 'validation.unique'] as $key) {
            expect(__($key, [], $locale))->not->toBe($key, "{$locale}: {$key} çevrilmemiş");
        }

        expect(__('validation.required', ['attribute' => 'X'], $locale))->toContain('X');
    }
});

it('gives different validation texts per locale', function () {
    $texts = collect(Locales::codes())->map(fn (string $locale): string => __('validation.required', [], $locale));

    expect($texts->unique())->toHaveCount(count(Locales::codes()));
});

// lang:check çıkış kodu 0 olmalı: dosya tutarlılığında (eksik/fazla dosya ve anahtar, boş değer, yer tutucu) hiç sorun yok.
it('has no empty values, placeholder mismatches or missing keys in any language file, framework groups included', function () {
    $issues = collect(app(LangAudit::class)->run(scanUsages: false))
        ->map(fn (array $issue): string => implode('/', array_filter([$issue['type'], $issue['locale'], $issue['group'], $issue['key']])))
        ->all();

    expect($issues)->toBe([]);
});

// Dil ayarlarının tek kaynağı config/locales.php'dir; app.php ve .env.example onu çoğaltmaz.
it('derives the application locales from config/locales.php only', function () {
    expect(config('app.locale'))->toBe(Locales::default())
        ->and(config('app.fallback_locale'))->toBe(Locales::fallback())
        ->and(file_get_contents(base_path('.env.example')))->not->toContain('APP_FALLBACK_LOCALE');
});

it('defines an Open Graph region for every supported locale', function () {
    expect(array_keys(config('locales.regions')))->toEqual(Locales::codes())
        ->and(Locales::region('en'))->toBe('US')
        ->and(Locales::region('xx'))->toBe('XX');
});

// docs/15-turkce-yazim.md: başlıkta sözcükler büyük harfle başlar, "ve" bağlacı küçük kalır.
it('keeps the conjunction lowercase in turkish seo headings', function () {
    $seo = require lang_path('tr/seo.php');

    expect($seo['settings']['tabs']['organization'])->toBe('Kuruluş ve Yapısal Veri')
        ->and($seo['settings']['tabs']['social'])->toBe('Sosyal ve Doğrulama');
});
