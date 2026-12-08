<?php

/*
|--------------------------------------------------------------------------
| Yönetim paneli güvenlik ayarları
|--------------------------------------------------------------------------
| Rol/izin haritası kod içindedir (`App\Auth\RolePermissions`); burada yalnızca davranış eşikleri
| ve saklama süreleri bulunur. Değerler ortam değişkenleriyle ezilebilir, varsayılanlar güvenlidir.
*/

return [

    /*
    | Hassas eylemlerde (rol değişimi, MFA sıfırlama, kritik ayarlar ...) parola yeniden doğrulandıktan sonra
    | geçerli kalan sabit pencere (dakika). Pencere her eylemde uzamaz.
    */
    'sudo_ttl_minutes' => (int) env('SECURITY_SUDO_TTL_MINUTES', 10),

    /*
    | Çok adımlı doğrulamanın (MFA) zorunlu olduğu roller (virgülle ayrılmış `UserRole` değerleri).
    | Bu rollerdeki hesaplar MFA kurmadan hiçbir panel sayfasını açamaz.
    */
    'mfa_required_roles' => array_values(array_filter(array_map('trim', explode(',', (string) env('SECURITY_MFA_REQUIRED_ROLES', 'owner,admin'))))),

    /*
    | Boşta kalma süresi (dakika): ayrıcalıklı roller (`mfa_required_roles`) bu süre etkinlik göstermezse
    | oturumları kapanır. Diğer roller oturum ömrüne (`SESSION_LIFETIME`) tabidir. 0 = kapalı.
    */
    'idle_timeout_minutes' => (int) env('SECURITY_IDLE_TIMEOUT_MINUTES', 30),

    /*
    | Güvenilir ters vekil (reverse proxy) IP'leri: virgülle ayrılmış adres/CIDR listesi, `*` (tüm vekiller)
    | veya boş. Boşken `X-Forwarded-*` başlıklarına güvenilmez ve istemci IP'si doğrudan bağlantıdan okunur.
    | Nginx/CDN arkasında bu değer ZORUNLUDUR; yoksa hız sınırı ve kilit tüm kullanıcılar için tek sayaç olur.
    */
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    /*
    | Kilit modeli. Hesap, saldırganın kolayca dışarıda tutabileceği biçimde kalıcı kilitlenmez:
    |  - IP + hesap: aynı IP'nin aynı hesaba pencere içindeki hatalı deneme sayısı `per_ip_attempts` değerine
    |    ulaşınca YALNIZCA o IP o hesap için engellenir; hesap ve meşru sahibi etkilenmez.
    |  - Hesap kilidi: her IP en çok `per_ip_attempts` kadar sayılır, toplam eşiklere ulaşınca (bu yalnızca
    |    birden çok IP'den gelen dağıtık saldırıda olur) hesap süreli kilitlenir. Kilit süre dolunca kendiliğinden açılır.
    |  - Sayım `window_minutes` penceresiyle, son başarılı giriş/kilit açma/kilit bitişinden sonraki denemelerle sınırlıdır.
    |  - Hesap sahibi kilit e-postasındaki imzalı bağlantıyla (`unlock_link_minutes`) veya parola sıfırlayarak kilidi açar.
    */
    'lockout' => [
        'window_minutes' => (int) env('SECURITY_LOCKOUT_WINDOW_MINUTES', 60),
        'per_ip_attempts' => (int) env('SECURITY_LOCKOUT_PER_IP_ATTEMPTS', 5),
        'unlock_link_minutes' => (int) env('SECURITY_UNLOCK_LINK_MINUTES', 120),

        /* Sınırlanmış toplam hatalı deneme sayısı => kilit süresi (dakika). */
        'steps' => [
            10 => 15,
            20 => 60,
            30 => 1440,
        ],

        /* Bilinmeyen e-postalar için bir IP'nin saatte en çok kaç kayıt üretebileceği (tablo şişmesini önler). */
        'unknown_email_rows_per_ip_hour' => 50,
    ],

    /* Daha önce görülmemiş IP/tarayıcıyla girişte hesap sahibine e-posta gönderilsin mi? */
    'notify_new_device' => (bool) env('SECURITY_NOTIFY_NEW_DEVICE', true),

    /* Giriş denemesi kayıtlarının (`login_attempts`) saklama süresi (gün). */
    'login_attempts_retention_days' => (int) env('SECURITY_LOGIN_ATTEMPTS_RETENTION_DAYS', 90),

    /*
    | İçerik Güvenliği Politikası (CSP) ayrıntıları. Kip (`enforce`/`report-only`/`off`) ve ek kökenler
    | `config/ops.php` içindeki `security_headers` bölümündedir; burada yalnız politikanın yapısını etkileyen kararlar vardır.
    |
    |  - `eval_routes`: Livewire'ın `wire:` yönergeleri Alpine ifadelerini `Function` ile değerlendirir; bu yüzden
    |    Livewire çalıştıran HERKESE AÇIK sayfalar `script-src` içinde `'unsafe-eval'` ister (destek portalı). `'unsafe-eval'`
    |    satır içi betik, olay işleyicisi ya da yabancı kaynak izni VERMEZ; bu sayfalarda satır içi betik ve stil yine
    |    yalnız istek başına nonce ile çalışır. Yalnız Livewire bileşeni taşıyan portal sayfaları listelenir (ana sayfa, talep
    |    sayfası ve bağlantı reddi sayfasını da çizen talep listesi); "alındı", anket ve ek uçları ile durum sayfası eval almaz.
    |    Site sayfaları ve diğer genel uçlar da eval almaz. Değerler rota adıdır.
    */
    'csp' => [
        'eval_routes' => ['support.portal.home', 'support.portal.ticket', 'support.portal.tickets'],
    ],

    'activity' => [

        /* Etkinlik günlüğü saklama süreleri (gün): güvenlik günlükleri daha uzun tutulur. */
        'retention_days' => [
            'default' => (int) env('SECURITY_ACTIVITY_RETENTION_DAYS', 365),
            'security' => (int) env('SECURITY_ACTIVITY_SECURITY_RETENTION_DAYS', 730),
        ],

        /* Uzun güvenlik günlüğü süresi uygulanan günlük adları. */
        'security_logs' => ['auth', 'security'],

        /* Hiçbir günlük kaydına girmeyen alanlar (sır değerleri); iç içe yapılarda da aranır. */
        'forbidden_attributes' => [
            'password', 'password_confirmation', 'remember_token', 'token', 'secret',
            'app_authentication_secret', 'app_authentication_recovery_codes',
            'license_key', 'key_hash', 'private_key', 'signing_key', 'api_key',
        ],

        /* Değeri günlüğe girmeyen, yalnızca "değişti" olarak kaydedilen kişisel alanlar (günlük adına göre). */
        'masked_attributes' => [
            'customers' => ['email', 'phone', 'tax_number', 'tax_office', 'address', 'notes'],
        ],

        /* Günlükte saklanan bir değerin en çok karakter sayısı; fazlası kırpılır. */
        'value_limit' => 500,
    ],

];
