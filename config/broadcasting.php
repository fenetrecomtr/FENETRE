<?php

/*
|--------------------------------------------------------------------------
| Yayın (broadcast) bağlantıları
|--------------------------------------------------------------------------
| Gerçek zamanlı akış Reverb ile yapılır (tek sunucu; Redis gerekmez). Geliştirme ve testte `log` bağlantısı
| kullanılabilir. Anahtarlar yalnız ortam değişkenlerinden okunur; alan adı/marka koda yazılmaz.
*/

return [

    'default' => env('BROADCAST_CONNECTION', 'null'),

    'connections' => [

        'reverb' => [
            'driver' => 'reverb',
            'key' => env('REVERB_APP_KEY'),
            'secret' => env('REVERB_APP_SECRET'),
            'app_id' => env('REVERB_APP_ID'),
            'options' => [
                'host' => env('REVERB_HOST'),
                'port' => env('REVERB_PORT', 443),
                'scheme' => env('REVERB_SCHEME', 'https'),
                'useTLS' => env('REVERB_SCHEME', 'https') === 'https',
            ],
            'client_options' => [
                /* Yayın isteği için kısa zaman aşımı: Reverb çökse bile panel isteği takılmaz. */
                'timeout' => 2,
                'connect_timeout' => 1,
            ],
        ],

        'log' => [
            'driver' => 'log',
        ],

        'null' => [
            'driver' => 'null',
        ],

    ],

];
