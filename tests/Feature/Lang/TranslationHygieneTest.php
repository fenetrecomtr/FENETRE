<?php

/**
 * Çeviriler düz metindir; HTML olarak basılmaları (XSS riski) kodda kalıcı olarak yasaktır.
 * Yasaklı kalıplar aşağıdaki gerekçeli istisna tablosu dışında hiçbir dosyada bulunamaz; tablo yalnız küçülür.
 *
 * @return array<string, string> göreli yol => istisna gerekçesi
 */
function translationHtmlExceptions(): array
{
    return [
        'resources/views/status/mail/notice-text.blade.php' => 'Düz metin e-posta: HTML bağlamı yok, kaçış metni bozar.',
        'resources/views/site/mail/form-submitted-text.blade.php' => 'Düz metin e-posta: HTML bağlamı yok, kaçış metni bozar.',
        'resources/views/site/forms/form.blade.php' => 'Onay metnine gömülen bağlantı x-ui.link bileşeninden (kaçışlı) üretilir; çeviri dosyası güvenilir kaynaktır.',
        'resources/views/billing/checkout/index.blade.php' => 'Onay metnine gömülen bağlantılar x-ui.link bileşeninden (kaçışlı) üretilir; çeviri dosyası güvenilir kaynaktır.',
        'app/Filament/Pages/Cms/ManageSiteSettings.php' => 'Ayar bağlantıları kaçışlı üretilip çeviriye gömülür; çeviri dosyası güvenilir kaynaktır.',
    ];
}

/**
 * Yasaklı kalıpları içeren dosyaları döndürür.
 *
 * @return list<string> göreli yollar
 */
function translationHtmlOffenders(): array
{
    // Boşluk ve satır sonu varyasyonları kalıbı aşmasın diye düzenli ifade kullanılır.
    $forbidden = ['/\{!!\s*(?:__|trans|@lang)\s*\(/', '/HtmlString\(\s*(?:__|trans)\s*\(/', '/Str::markdown\(\s*(?:__|trans)\s*\(/'];
    $offenders = [];

    foreach ([app_path(), resource_path('views'), base_path('routes')] as $root) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if (! $file->isFile() || ! preg_match('/\.(php|blade\.php)$/', $file->getFilename())) {
                continue;
            }

            $contents = file_get_contents($file->getPathname());

            foreach ($forbidden as $pattern) {
                if (preg_match($pattern, $contents) === 1) {
                    $offenders[] = substr($file->getPathname(), strlen(base_path()) + 1);

                    break;
                }
            }
        }
    }

    sort($offenders);

    return $offenders;
}

it('never renders translations as raw html outside the reviewed exceptions', function () {
    $unexpected = array_values(array_diff(translationHtmlOffenders(), array_keys(translationHtmlExceptions())));

    expect($unexpected)->toBe([]);
});

it('keeps the raw html exception table minimal', function () {
    $stale = array_values(array_diff(array_keys(translationHtmlExceptions()), translationHtmlOffenders()));

    expect($stale)->toBe([]);
});
