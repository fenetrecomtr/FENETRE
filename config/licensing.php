<?php

/*
|--------------------------------------------------------------------------
| Lisans sunucusu (ERP istemci sözleşmesi: /activate, /check, /module/request, /update/*)
|--------------------------------------------------------------------------
| Yalnızca ortam/altyapı değerleri bulunur; iş kuralları (süre, etkinleştirme sınırı) lisans kaydındadır.
| Marka veya alan adı literal olarak yazılmaz. Özel imza anahtarı veritabanında tutulmaz; dosya yolu aşağıdadır.
*/

return [

    /* API yol öneki (`/{route_prefix}/activate` ...). */
    'route_prefix' => env('LICENSE_API_PREFIX', 'license'),

    'signing' => [
        /*
         * Özel anahtar dosyalarının dizini (`{kid}.pem`). Zorunludur ve proje kökünün (dolayısıyla storage/ ve
         * public/ dizinlerinin) DIŞINDA olmalıdır; depoya ve deploy paketine girmez, izin 0700/0400.
         */
        'keys_directory' => env('LICENSE_SIGNING_KEYS_DIRECTORY'),

        /* Parola dosyası yolu (anahtar parolalıysa); parolanın kendisi hiçbir dosyaya yazılmaz. */
        'passphrase_file' => env('LICENSE_SIGNING_PASSPHRASE_FILE'),

        /* Yeni anahtar çiftinin RSA bit uzunluğu (en az 2048; üretimde 4096). */
        'bits' => (int) env('LICENSE_SIGNING_BITS', 4096),
    ],

    /*
     * Panel ayarı (yönetim sayfası) devreye girene kadar kullanılan varsayılan iş kuralı değerleri;
     * `LicenseOptions` sözleşmesinin yapılandırma sürücüsü bunları okur.
     */
    'defaults' => [
        'grace_days' => (int) env('LICENSE_DEFAULT_GRACE_DAYS', 7),
        'max_activations' => 1,
        /* Modül satın alma adresi (https zorunlu); boşsa ERP'ye adres döndürülmez. */
        'purchase_url' => env('LICENSE_PURCHASE_URL'),
        'download_link_ttl_minutes' => 15,
        /* Aynı lisans için 24 saatte bu kadar farklı alan adı reddedilirse paylaşım şüphesi bildirilir. */
        'sharing_alert_threshold' => 3,
        'auto_suspend_on_sharing' => false,
        /* Süresi dolan lisansa tanınan ek tolerans (gün). */
        'renewal_courtesy_days' => 0,
    ],

    /*
     * Sürüm yayın sertleştirmesi. `require_two_person`: yükleyen yayımlayamaz, ikinci yetkili hesap olmasa bile;
     * kullanıcısız (komut satırı) yayımlama ve tek yönetici yalnız doğrulanmış çevrimdışı imzayla yayımlar.
     * `verification_key_file`: operatörün çevrimdışı tuttuğu sürüm anahtarının GENEL anahtar dosyası (PEM).
     */
    'release' => [
        'require_two_person' => (bool) env('LICENSE_RELEASE_REQUIRE_TWO_PERSON', true),
        'verification_key_file' => env('LICENSE_RELEASE_VERIFICATION_KEY_FILE'),
    ],

    /*
     * Sağlık denetimi (`licensing:health`). `max_clock_skew_seconds`: sunucu saati ile kaynak arasında kabul edilen
     * fark (ERP cevap penceresi dardır). `time_source_url`: isteğe bağlı https adresi; `Date` başlığı saat kaynağı olur.
     */
    'health' => [
        'max_clock_skew_seconds' => (int) env('LICENSE_HEALTH_MAX_CLOCK_SKEW', 30),
        'time_source_url' => env('LICENSE_HEALTH_TIME_SOURCE_URL'),
    ],

    /* Oran sınırları (istek/dakika veya saat; ayrıntı lisans planı §4.4). */
    'limits' => [
        'global_per_minute' => (int) env('LICENSE_LIMIT_GLOBAL', 120),
        'activate_per_minute' => (int) env('LICENSE_LIMIT_ACTIVATE', 6),
        'activate_per_hour_ip' => (int) env('LICENSE_LIMIT_ACTIVATE_IP', 30),
        'check_per_hour' => (int) env('LICENSE_LIMIT_CHECK', 12),
        'update_per_hour' => (int) env('LICENSE_LIMIT_UPDATE', 30),
        'module_per_hour' => (int) env('LICENSE_LIMIT_MODULE', 10),
        'invalid_per_minute' => (int) env('LICENSE_LIMIT_INVALID', 10),
        'package_per_hour' => (int) env('LICENSE_LIMIT_PACKAGE', 6),
    ],

    'download' => [
        /* Nginx X-Accel-Redirect iç yolu; boşsa PHP akışı kullanılır. */
        'accel_redirect' => env('LICENSE_ACCEL_REDIRECT'),
        'max_bytes' => (int) env('LICENSE_PACKAGE_MAX_BYTES', 2147483648),
    ],

    /* Paket incelemesi uzun sürebilir: iş, `retry_after` değeri yüksek uzun ömürlü bağlantıda çalışır (`config/queue.php` -> `ops_long`). */
    'release_queue' => [
        'connection' => env('LICENSE_RELEASE_QUEUE_CONNECTION', env('BACKUP_QUEUE_CONNECTION', 'ops_long')),
        'name' => env('LICENSE_RELEASE_QUEUE_NAME', env('BACKUP_QUEUE_NAME', 'ops')),
    ],

    /* Yüklenen sürüm paketinin denetim sınırları (zip bombası ve yol geçişi önlemi). */
    'inspection' => [
        'max_entries' => (int) env('LICENSE_PACKAGE_MAX_ENTRIES', 20000),
        'max_unpacked_bytes' => (int) env('LICENSE_PACKAGE_MAX_UNPACKED_BYTES', 4294967296),
        'max_ratio' => (int) env('LICENSE_PACKAGE_MAX_RATIO', 100),
    ],

    /* Kontrol günlüğü saklama süresi (gün); Prunable ile budanır. */
    'check_log_retention_days' => (int) env('LICENSE_CHECK_LOG_RETENTION_DAYS', 180),
];
