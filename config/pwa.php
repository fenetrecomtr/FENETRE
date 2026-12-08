<?php

use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| PWA (uygulama hissi) yapılandırması
|--------------------------------------------------------------------------
| Marka, renk ve alan adı değerleri burada DEĞİL, panelden yönetilen ayarlardadır (PwaSettings,
| GeneralSettings). Burada yalnızca teknik sabitler: ikon seti, kısayol kataloğu, önbellek kuralları.
*/

return [

    // Önbellek adı öneki (aynı origin'deki başka uygulamalarla çakışmaz). Herkese açık service worker betiğine
    // yazıldığı için gizli bir değerden türetilmez: PWA_CACHE_PREFIX, yoksa uygulama adının slug'ı.
    'cache_prefix' => env('PWA_CACHE_PREFIX') ?: Str::slug((string) env('APP_NAME', 'app')) ?: 'app',

    // Oluşturulan ikonların yazıldığı dizin (storage/app altında).
    'icon_directory' => 'pwa/icons',

    // Monogram için kullanılan yazı tipi: resources/ altında göreli yol (SIL OFL; lisans notu aynı dizinde).
    // Mutlak yola çalışma zamanında çözülür; böylece config:cache sonrası dağıtım dizini değişse de yol bayatlamaz.
    'font' => 'pwa/fonts/InstrumentSans-SemiBold.ttf',

    // Kaynak logonun en çok kenar uzunluğu (px) ve en çok dosya boyutu (KB).
    'source_max_edge' => 4096,

    // Kaynak logonun en çok piksel sayısı (GD truecolor bellekte piksel başına 4 bayt tutar; 4 MP ~ 16 MB).
    'source_max_pixels' => 4_000_000,
    'source_max_kilobytes' => 4096,

    /*
     * İkon seti. kind: any (şeffaf zemin) | maskable (dolu zemin, güvenli bölge) | apple (dolu, şeffaflıksız) | favicon.
     * Ad -> boyut. Adlar rota parametresi olarak yalnızca bu listeden kabul edilir.
     */
    'icons' => [
        'icon-48.png' => ['size' => 48, 'kind' => 'any'],
        'icon-96.png' => ['size' => 96, 'kind' => 'any'],
        'icon-192.png' => ['size' => 192, 'kind' => 'any'],
        'icon-512.png' => ['size' => 512, 'kind' => 'any'],
        'maskable-192.png' => ['size' => 192, 'kind' => 'maskable'],
        'maskable-512.png' => ['size' => 512, 'kind' => 'maskable'],
        'apple-touch-icon.png' => ['size' => 180, 'kind' => 'apple'],
        'favicon-16.png' => ['size' => 16, 'kind' => 'favicon'],
        'favicon-32.png' => ['size' => 32, 'kind' => 'favicon'],
    ],

    // favicon.ico içine gömülen PNG boyutları.
    'ico_sizes' => [16, 32, 48],

    // Maskable ikonda logonun kaplayabileceği oran (güvenli bölge: merkez dairenin yarıçapı %40).
    'maskable_content_ratio' => 0.58,

    // "any" ikonlarda logo oranı (kare tuvalde %10 iç boşluk).
    'any_content_ratio' => 0.8,

    // Manifest kategorileri için seçilebilir değerler (W3C kayıt defteri alt kümesi).
    'categories' => [
        'business', 'productivity', 'utilities', 'finance', 'shopping', 'lifestyle', 'education', 'news',
    ],

    // Kısayol kataloğu anahtarları (sıra panel sırasıdır); çözümleme ShortcutCatalog'dadır.
    'shortcut_keys' => ['dashboard', 'customers', 'plans', 'modules', 'settings'],
    'shortcuts_max' => 4,

    // Service worker: önbelleğe alınabilecek statik varlık önekleri ve dokunulmayacak yollar.
    'static_prefixes' => ['/build/assets/', '/js/filament/', '/css/filament/', '/fonts/', '/pwa/icons/'],
    'bypass_prefixes' => ['/livewire', '/filament', '/api', '/up', '/storage', '/.well-known/', '/pwa/admin', '/pwa/site'],
    'max_static_entries' => 120,

    // iOS açılış görselleri: [genişlik, yükseklik, piksel oranı] (dikey; yatay karşılığı otomatik üretilir).
    'ios_splash' => [
        [430, 932, 3], [393, 852, 3], [428, 926, 3], [390, 844, 3], [375, 812, 3], [375, 667, 2],
        [768, 1024, 2], [820, 1180, 2], [834, 1194, 2], [1024, 1366, 2],
    ],

    // Çevrimdışı sayfa ve ikon rotaları için istek sınırı (dakikada).
    'throttle_per_minute' => (int) env('PWA_THROTTLE_PER_MINUTE', 600),
];
