<?php

/*
| Depolama düzeni: kullanıcıya açık medya klasöründe (`storage/app/public` ve `public/storage`) rastgele, özet (hash)
| ya da yalnız sayıdan oluşan dosya adı bulunmaz (`1.svg`, `3.webp`, `asdadqwe34214321.webp` yasak).
*/

it('has no digit-only or hash-like file names in the public media folders', function () {
    $offenders = [];

    foreach ([storage_path('app/public'), public_path('storage')] as $root) {
        if (! is_dir($root)) {
            continue;
        }

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS | FilesystemIterator::FOLLOW_SYMLINKS));

        foreach ($files as $file) {
            $stem = pathinfo($file->getFilename(), PATHINFO_FILENAME);

            if ($file->isFile() && preg_match('/^(?:\d+|[0-9a-f]{24,})$/i', $stem) === 1) {
                $offenders[] = $file->getPathname();
            }
        }
    }

    expect($offenders)->toBe([]);
});
