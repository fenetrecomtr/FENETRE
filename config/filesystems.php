<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    /* Özel diskler (web'den servis edilmez): sürüm paketleri, destek ekleri/ham e-posta, fatura PDF'leri, yedekler. */
    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            /* İmzalı geçici adres rotaları (`/storage/{path}`) kapalı: kök özel disklerin üst dizinidir, kullanılmayan rota yüzeyi açmasın. */
            'serve' => false,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            // Göreli adres: medya, sayfayı sunan host'a göre çözülür (CSP `img-src 'self'`, www/apex ve proxy farkı, host'suz sayfa önbelleği).
            // Mutlak adres gereken yerler (og:image, site haritası, JSON-LD) `SiteIdentity::url()` ile üretilir.
            'url' => '/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        'releases' => [
            'driver' => 'local',
            'root' => storage_path('app/private/releases'),
            'visibility' => 'private',
            'serve' => false,
            'throw' => true,
            'report' => false,
        ],

        'support' => [
            'driver' => 'local',
            'root' => storage_path('app/private/support'),
            'visibility' => 'private',
            'serve' => false,
            'throw' => true,
            'report' => false,
        ],

        'support_raw' => [
            'driver' => 'local',
            'root' => storage_path('app/private/support-raw'),
            'visibility' => 'private',
            'serve' => false,
            'throw' => true,
            'report' => false,
        ],

        'billing' => [
            'driver' => 'local',
            'root' => storage_path('app/private/billing'),
            'visibility' => 'private',
            'serve' => false,
            'throw' => true,
            'report' => false,
        ],

        'backups' => [
            'driver' => 'local',
            // Üretimde `BACKUP_DIRECTORY` ile uygulama dizininin dışındaki (0700) bir yol verilmelidir.
            'root' => env('BACKUP_DIRECTORY') ?: storage_path('app/private/backups'),
            'visibility' => 'private',
            'serve' => false,
            'throw' => true,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
