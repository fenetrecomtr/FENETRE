<?php

/*
|--------------------------------------------------------------------------
| İletişim altyapısı: e-posta, SMS, bildirim ve webhook çıkışı (yalnız ortam/altyapı)
|--------------------------------------------------------------------------
| SMTP/SMS kimlik bilgileri ve alıcı tercihleri panelden (şifreli ayar) yönetilir; burada yalnızca kuyruk
| adları, sürücü anahtarları ve güvenlik sınırları bulunur.
*/

return [

    /* Adlandırılmış kuyruklar; supervisor işçileri bunları sırayla dinler. */
    'queues' => [
        'critical' => 'critical',
        'messages' => 'messages',
        'webhooks' => 'webhooks',
        'default' => 'default',
        'low' => 'low',
    ],

    /*
     * Alıcı adresi özet (HMAC) anahtarı: bastırma listesi (abonelikten çıkma, bounce) ve alıcı araması bu özetle eşleşir.
     * Boşsa APP_KEY kullanılır; APP_KEY döndürülecekse ÖNCE bu değere o anki APP_KEY değeri yazılmalıdır, aksi halde eski
     * özetler eşleşmez ve bastırılmış adreslere yeniden gönderim olur. Kurulumda bağımsız bir değer verilmesi önerilir.
     */
    'address_hash_key' => env('COMMS_ADDRESS_HASH_KEY'),

    /* Bildirim hattı: gönderim, tekrar deneme ve canlı yayın davranışı. */
    'dispatch' => [
        /* Panel içi bildirimin Reverb ile canlı yayını (Reverb kurulmadan kapalı kalır). */
        'broadcast' => (bool) env('COMMS_BROADCAST', false),
        /* Dağıtımda hata olursa asıl iş akışı (ödeme, lisans) bozulmasın: hata günlüğe yazılır, istisna fırlatılmaz. */
        'swallow_errors' => true,
    ],

    'mail' => [
        /* Denenme sırası (failover): ilk sürücü başarısız olursa sıradaki denenir. Adlar `MailTransportManager` kayıtlarıdır. */
        'transports' => array_values(array_filter(array_map('trim', explode(',', (string) env('COMMS_MAIL_TRANSPORTS', 'laravel'))))),
        /* `laravel` sürücüsünün kullandığı Laravel mailer adı (boşsa `mail.default`). */
        'mailer' => env('COMMS_MAIL_MAILER'),
        /* Dakikada en fazla gönderilecek e-posta (kuyruk işçisi sınırı). */
        'max_per_minute' => (int) env('COMMS_MAIL_MAX_PER_MINUTE', 60),
        /* Açıkken üretim dışı ortamlarda gerçek gönderim yapılmaz, yalnız günlük sürücüsü kullanılır (varsayılan kapalı). */
        'suppress_in_non_production' => (bool) env('COMMS_MAIL_SUPPRESS_NON_PRODUCTION', false),
        /* DNS denetimi: boşsa gönderen adresinin alan adı kullanılır; DKIM seçicileri virgülle ayrılır. */
        'dns' => [
            'domain' => env('COMMS_MAIL_DNS_DOMAIN'),
            'dkim_selectors' => array_values(array_filter(explode(',', (string) env('COMMS_MAIL_DKIM_SELECTORS', 'default')))),
        ],
        /* Geri dönüş (bounce/şikayet) kutusu: IMAP; ana bilgisayar ve kullanıcı boşsa kutu kapalı sayılır. */
        'inbound' => [
            'host' => env('COMMS_INBOUND_HOST'),
            'port' => (int) env('COMMS_INBOUND_PORT', 993),
            'encryption' => env('COMMS_INBOUND_ENCRYPTION', 'ssl'),
            'validate_cert' => (bool) env('COMMS_INBOUND_VALIDATE_CERT', true),
            'username' => env('COMMS_INBOUND_USERNAME'),
            'password' => env('COMMS_INBOUND_PASSWORD'),
            'folder' => env('COMMS_INBOUND_FOLDER', 'INBOX'),
            'processed_folder' => env('COMMS_INBOUND_PROCESSED_FOLDER'),
        ],
    ],

    /* Sağlayıcı geri bildirim kancaları (`/hooks/comms/...`): boş anahtar o sağlayıcının kancasını kapatır (her istek 401). */
    'hooks' => [
        /* İmzalı zaman damgasının kabul edilen en büyük sapması (saniye): tekrar saldırısı penceresi. */
        'tolerance_seconds' => (int) env('COMMS_HOOK_TOLERANCE_SECONDS', 300),
        'generic' => ['secret' => env('COMMS_HOOK_GENERIC_SECRET')],
        'mailgun' => ['signing_key' => env('COMMS_HOOK_MAILGUN_SIGNING_KEY')],
        'postmark' => ['token' => env('COMMS_HOOK_POSTMARK_TOKEN')],
    ],

    'sms' => [
        'default_driver' => env('SMS_DRIVER', 'fake'),
        /* Başında ülke kodu olmayan ulusal numaralara eklenen ön ek. */
        'default_country_prefix' => env('SMS_DEFAULT_COUNTRY_PREFIX', '+90'),
        'max_per_minute' => (int) env('COMMS_SMS_MAX_PER_MINUTE', 30),
        /* Aynı numaraya 24 saatte en çok gidecek SMS (maliyet suistimali ve fırtına koruması); 0 = sınırsız. */
        'max_per_recipient_per_day' => (int) env('COMMS_SMS_MAX_PER_RECIPIENT_PER_DAY', 10),
        /* Ülke çağrı koduna göre parça başı birim fiyat (örn. `'90' => '0.4500'`; `*` = diğerleri). Maliyet tahmini içindir; ondalık METİN olmalıdır. */
        'unit_prices' => ['*' => (string) env('COMMS_SMS_UNIT_PRICE', '0.0000')],
        /* Şablon "Test Gönder" SMS'inin gidebileceği numaralar (E.164, virgülle ayrılır); boşsa SMS testi kapalıdır. */
        'test_numbers' => array_values(array_filter(array_map('trim', explode(',', (string) env('COMMS_SMS_TEST_NUMBERS', ''))))),
        /* Varsayılan sürücü `auto` ise numaranın ülke çağrı koduna göre sağlayıcı seçilir (örn. `'90' => 'netgsm'`). */
        'routes' => ['90' => 'netgsm'],
        /* `auto` iken yönlendirmesi olmayan (yurt dışı) numaraların sağlayıcısı. */
        'international_driver' => env('SMS_INTERNATIONAL_DRIVER', 'twilio'),
        'netgsm' => [
            'usercode' => env('NETGSM_USERCODE'),
            'password' => env('NETGSM_PASSWORD'),
            'header' => env('NETGSM_HEADER'),
        ],
        /* Twilio: `password` Auth Token'dır; `from` numara ya da `MG...` Messaging Service SID'dir. */
        'twilio' => [
            'account_sid' => env('TWILIO_ACCOUNT_SID'),
            'password' => env('TWILIO_AUTH_TOKEN'),
            'from' => env('TWILIO_FROM'),
        ],
    ],

    /* Panelden girilen sunucu adlarının güvenliği: iç ağ adresleri yalnızca geliştirmede açılabilir. */
    'settings' => [
        'allow_private_hosts' => (bool) env('COMMS_ALLOW_PRIVATE_HOSTS', false),
    ],

    /* Mesaj işi: deneme sayısı ve bekleme aralıkları (saniye). */
    'delivery' => [
        'tries' => 6,
        'backoff' => [30, 120, 600, 1800, 7200],
    ],

    /* Şablon sürümleri: şablon başına saklanan son sürüm sayısı. */
    'templates' => [
        'max_versions' => 50,
    ],

    /* Gönderim günlüğü saklama süreleri (gün): gövde, üst veri ve güvenlik kategorisi. */
    'retention' => [
        'body_days' => 90,
        'meta_days' => 400,
        'security_days' => 730,
    ],

    /* Otomatik bastırma eşikleri: aynı adres için pencere içindeki geri dönüş sayısı. */
    'suppression' => [
        /* Kalıcı geri dönüş: bu kadar olayda adres bastırılır (1 = ilk olayda). */
        'hard_bounce_threshold' => 1,
        /* Geçici geri dönüş (dolu kutu, geçici hata): pencere içinde bu kadar olayda adres geçici bastırılır. */
        'soft_bounce_threshold' => 5,
        /* Geri dönüşlerin sayıldığı pencere (gün). */
        'window_days' => 30,
        /* Geçici bastırmanın süresi (gün); sonra adres kendiliğinden yeniden açılır. */
        'soft_bounce_days' => 7,
    ],
];
