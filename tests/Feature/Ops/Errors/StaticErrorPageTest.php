<?php

use App\Support\DesignSystem\FontFiles;
use Illuminate\Support\Facades\File;

/*
| Nginx'in uygulama düştüğünde sunduğu statik bakım sayfası ve tek dosyalık stil/betiği: uygulamadan bağımsız,
| beş dilli, satır içi stil/betik yok, koyu tema yok, Geist.
*/

/** Statik sayfayı geçici bir dizine üretir ve içeriğini döndürür. */
function buildStaticErrorPage(): string
{
    $directory = sys_get_temp_dir().'/errors-'.bin2hex(random_bytes(4));

    test()->artisan('ops:errors:build', ['--path' => $directory])->assertSuccessful();

    $html = (string) file_get_contents($directory.'/503.html');
    File::deleteDirectory($directory);

    return $html;
}

it('builds the static 503 page with every supported language', function () {
    $html = buildStaticErrorPage();

    foreach (array_keys(config('locales.supported')) as $locale) {
        app()->setLocale($locale);

        expect($html)->toContain(__('ops_errors.503.title'))->toContain('data-locale="'.$locale.'"')->toContain('lang="'.$locale.'"');
    }

    expect($html)->toContain('<html lang="'.config('locales.default').'">')->toContain('name="robots" content="noindex, nofollow"');
});

it('depends only on the static stylesheet, the language picker script and the self-hosted font', function () {
    $html = buildStaticErrorPage();

    expect($html)->toContain('href="/errors/errors.css"')->toContain('<script src="/errors/errors.js" defer></script>')
        ->toContain(FontFiles::REGULAR)
        ->not->toContain('/build/')->not->toContain('<style')->not->toContain(' style="')
        ->and(preg_match('#<script(?![^>]*\bsrc=)#', $html))->toBe(0);
});

it('keeps the static assets standalone, light-only and on the design scale', function () {
    $css = (string) file_get_contents(public_path('errors/errors.css'));
    $script = (string) file_get_contents(public_path('errors/errors.js'));

    expect($css)->toContain('font-family: "Geist"')->toContain('/fonts/geist/')
        ->not->toContain('prefers-color-scheme')->not->toContain('@import')->not->toContain('url(http')
        ->and($css)->toContain('color-scheme: light')
        ->and($script)->toContain('data-locale')->not->toContain('eval(');

    // En büyük başlık 20px (tasarım sistemi 2xl): daha büyük yazı boyutu tanımlanmaz.
    preg_match_all('/font-size:\s*([\d.]+)rem/', $css, $sizes);

    expect(max(array_map('floatval', $sizes[1])))->toBeLessThanOrEqual(1.25);
});

it('ships the font files the static pages reference', function () {
    $css = (string) file_get_contents(public_path('errors/errors.css'));

    preg_match_all('#url\("(/fonts/[^"]+)"\)#', $css, $files);

    expect($files[1])->not->toBeEmpty();

    foreach ($files[1] as $file) {
        expect(file_exists(public_path($file)))->toBeTrue();
    }
});
