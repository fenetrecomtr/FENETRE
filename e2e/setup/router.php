<?php

/*
| Uçtan uca örneğinin yönlendiricisi. `public/storage` bağlantısı geliştirme deposunu gösterir; örnek ise kendi
| geçici deposunu (`LARAVEL_STORAGE_PATH`) kullanır. `/storage/*` bu yüzden örneğin kendi genel diskinden sunulur
| (geliştirme dosyaları hiç okunmaz); dosya yoksa istek uygulamaya düşer. Diğer her istek çerçevenin
| yönlendiricisine aittir. Çalışma dizini `public/` olmalıdır.
*/

$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if (! str_starts_with($path, '/storage/')) {
    return require __DIR__.'/../../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
}

$root = realpath(getenv('LARAVEL_STORAGE_PATH').'/app/public');
$file = $root === false ? false : realpath($root.substr($path, strlen('/storage')));

if ($file !== false && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file)) {
    $type = str_ends_with($file, '.svg') ? 'image/svg+xml' : (mime_content_type($file) ?: 'application/octet-stream');
    header('Content-Type: '.$type);
    header('Content-Length: '.filesize($file));
    readfile($file);

    return true;
}

$_SERVER['SCRIPT_FILENAME'] = getcwd().'/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';

require getcwd().'/index.php';
