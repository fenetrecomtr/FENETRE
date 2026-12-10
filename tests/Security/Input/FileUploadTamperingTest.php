<?php

/*
| Filament `FileUpload` alanı durumdaki bir dizeyi dosya yolu sayar. `storeFiles(false)` ile geçici yükleme okuyan
| alanlarda `preventFilePathTampering()` açık olmazsa istemci özel diskteki başka bir dosyayı (yedek, fatura, sürüm
| paketi) gösterip önizleme adresi alabilir. Medya kütüphanesi alanları (`SpatieMediaLibraryFileUpload`) kayıt
| kimlikleriyle çalışır ve kendi korumasını taşır.
*/

it('protects every plain file upload field against file path tampering', function () {
    $offenders = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path('Filament'), FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $source = (string) file_get_contents($file->getPathname());

        if (preg_match('/(?<![A-Za-z])FileUpload::make\(/', $source) === 1 && ! str_contains($source, 'preventFilePathTampering()')) {
            $offenders[] = str_replace(base_path().'/', '', $file->getPathname());
        }
    }

    expect($offenders)->toBe([]);
});
