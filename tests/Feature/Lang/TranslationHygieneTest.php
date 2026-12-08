<?php

// Çeviriler düz metindir; HTML olarak basılmaları (XSS riski) kodda kalıcı olarak yasaktır.
it('never renders translations as raw html', function () {
    $forbidden = ['{!! __(', '{!! trans(', '{!! @lang', 'HtmlString(__(', 'HtmlString(trans(', 'new HtmlString(__'];
    $roots = [app_path(), resource_path('views'), base_path('routes')];

    foreach ($roots as $root) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if (! $file->isFile() || ! preg_match('/\.(php|blade\.php)$/', $file->getFilename())) {
                continue;
            }

            $contents = file_get_contents($file->getPathname());

            foreach ($forbidden as $pattern) {
                expect($contents)->not->toContain($pattern, "{$file->getPathname()}: '{$pattern}' kullanılamaz");
            }
        }
    }
});
