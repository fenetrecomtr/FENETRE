<?php

/*
|--------------------------------------------------------------------------
| Yönetim paneli: adres yasakları, Kontrol Paneli önbelleği, gerçek zamanlı akış ve arama (yalnız ortam/altyapı)
|--------------------------------------------------------------------------
*/

return [

    'path' => [
        /*
         * Panel adresi olarak kullanılamayacak ek ilk yol parçaları (`site.reserved_segments`, dil kodları ve site
         * uçlarına ek): web sunucusu/Reverb yolları, çerçeve ve paket uçları, herkese açık dizinler.
         */
        'forbidden' => [
            'app', 'apps', 'assets', 'auth', 'broadcasting', 'css', 'errors', 'filament', 'fonts', 'images', 'img', 'js',
            'login', 'logout', 'public', 'sanctum', 'storage', 'vendor',
        ],
    ],

    'dashboard' => [
        /* Ölçüm önbelleği süreleri (saniye). */
        'cache_ttl' => ['counts' => 60, 'lists' => 60, 'chart' => 300, 'health' => 15, 'support' => 30, 'security' => 120],
        'max_custom_range_days' => 730,
        /* Özel tarih aralığı ölçümleri çok kısa önbelleklenir (istemci kontrollü anahtar çoğalmasını sınırlar). */
        'custom_range_ttl' => 30,
        'expiring_days' => [7, 14, 30],
    ],

    'realtime' => [
        /* Reverb çalışmıyorsa kapalı tutulur; arayüz yoklamaya düşer. */
        'enabled' => (bool) env('PANEL_REALTIME_ENABLED', false),
        /* `/broadcasting/auth` için kullanıcı/IP başına dakikalık en çok yetkilendirme isteği. */
        'auth_attempts_per_minute' => 60,
        /* Altyapı uyarısı (Reverb/arama) bildirimi için art arda değerlendirme sayısı (5 dakikalık aralıkla). */
        'notify_after_failures' => 3,
        'poll_fallback_seconds' => 20,
        'poll_baseline_seconds' => 90,
    ],

    'search' => [
        'min_chars' => 2,
        'limit_per_group' => 6,
        'debounce_ms' => 150,
        'recent_limit' => 25,
    ],
];
