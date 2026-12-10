<?php

use App\Settings\GeneralSettings;
use App\Settings\PwaSettings;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/*
| Site yüzeyinin çevrimdışı sayfası: tasarım sistemi görünümü, beş dil, tek dosyalık stil/betik, satır içi kod yok, koyu tema yok.
| Yönetim yüzeyinin sayfası (`pwa.offline`) ayrıdır ve değişmez (bkz. tests/Feature/Pwa/OfflinePageTest.php).
*/

it('serves a standalone offline page with all five languages and the brand from settings', function () {
    app(GeneralSettings::class)->fill(['site_name' => 'Acme Portal'])->save();

    $response = $this->get(route('pwa.site.offline'))->assertOk();
    $html = $response->getContent();

    expect($response->headers->get('X-Robots-Tag'))->toBe('noindex')
        ->and($response->headers->getCookies())->toBeEmpty()
        ->and($html)->toContain('name="robots" content="noindex, nofollow"')->toContain('Acme Portal')
        ->toContain('href="/errors/errors.css"')->toContain('src="/errors/errors.js"')
        ->toContain('<html lang="'.config('locales.default').'">');

    foreach (array_keys(config('locales.supported')) as $locale) {
        expect($html)->toContain('data-locale="'.$locale.'"')->toContain(__('site_system_surfaces.offline.title', [], $locale).' - Acme Portal');
    }
});

it('shows only the default language until the picker script chooses another', function () {
    $html = $this->get(route('pwa.site.offline'))->assertOk()->getContent();

    foreach (array_keys(config('locales.supported')) as $locale) {
        $hidden = (bool) preg_match('/<section[^>]*data-locale="'.$locale.'"[^>]*\bhidden\b/', $html);

        expect($hidden)->toBe($locale !== config('locales.default'));
    }

    // Betik olmadan da çalışır: yeniden dene bağlantısı geçerli adrese döner.
    expect($html)->toContain('href=""');
});

it('contains no inline style or script and no dark theme', function () {
    $html = $this->get(route('pwa.site.offline'))->assertOk()->getContent();

    expect($html)->not->toContain('<style')->not->toContain(' style="')->not->toContain('prefers-color-scheme')
        ->and(preg_match('#<script(?![^>]*\bsrc=)#', $html))->toBe(0)
        ->and($html)->toContain('name="color-scheme" content="light"');
});

it('takes the browser bar color and the icon from the panel settings', function () {
    $settings = app(PwaSettings::class);
    $settings->theme_color = '#123456';
    $settings->save();

    $html = $this->get(route('pwa.site.offline'))->assertOk()->getContent();

    expect($html)->toContain('<meta name="theme-color" content="#123456">')->toContain('/pwa/icons/')
        ->and(substr_count($html, 'name="theme-color"'))->toBe(1);
});

it('uses the site offline page as the target of the site worker only', function () {
    expect(route('pwa.site.offline', [], false))->toBe('/pwa/site/offline')
        ->and(route('pwa.offline', [], false))->toBe('/pwa/offline');

    $admin = $this->get(route('pwa.offline'))->assertOk()->getContent();

    expect($admin)->toContain('<style')->not->toContain('/errors/errors.css');
});

it('picks the offline language from the address prefix, then the site preference, then the browser', function (string $path, string $cookie, array $browser, string $expected) {
    $node = (new ExecutableFinder)->find('node');

    if ($node === null) {
        $this->markTestSkipped('Node bulunamadı.');
    }

    $html = $this->get(route('pwa.site.offline'))->getContent();
    expect($html)->toContain('data-language-cookie="'.config('site_chrome.language_cookie').'"');

    $input = json_encode(['path' => $path, 'cookie' => $cookie === '' ? '' : config('site_chrome.language_cookie').'='.$cookie, 'browser' => $browser, 'name' => config('site_chrome.language_cookie')]);
    $locales = json_encode(array_keys(config('locales.supported')));
    $default = json_encode(config('locales.default'));
    $probe = sys_get_temp_dir().'/'.uniqid('offline-lang-', true).'.js';
    file_put_contents($probe, "const input = {$input};\n"
        ."const section = (code) => ({ code, hidden: code !== {$default}, getAttribute: (name) => name === 'data-locale' ? code : null });\n"
        ."const sections = {$locales}.map(section); let lang = {$default};\n"
        ."global.document = { cookie: input.cookie, querySelectorAll: () => sections, querySelector: (selector) => selector === '[data-language-cookie]' ? { getAttribute: () => input.name } : null, documentElement: { getAttribute: () => lang, setAttribute: (name, value) => { lang = value; } } };\n"
        ."global.window = { location: { pathname: input.path }, addEventListener: () => {} };\n"
        ."Object.defineProperty(global, 'navigator', { value: { languages: input.browser } });\n"
        .file_get_contents(public_path('errors/errors.js'))."\n"
        ."console.log(sections.filter((item) => !item.hidden).map((item) => item.code).join(','));\n");

    try {
        $process = new Process([$node, $probe]);
        $process->run();
    } finally {
        @unlink($probe);
    }

    expect(trim($process->getOutput()))->toBe($expected, $process->getErrorOutput());
})->with([
    'prefix wins' => ['/en/pricing/', 'de', ['tr-TR'], 'en'],
    'preference next' => ['/pricing/', 'de', ['tr-TR'], 'de'],
    'browser next' => ['/pricing/', '', ['fr-FR'], 'fr'],
    'default last' => ['/support', '', ['ja-JP'], 'tr'],
]);
