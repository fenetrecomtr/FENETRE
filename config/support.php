<?php

/*
|--------------------------------------------------------------------------
| Destek sistemi (yalnız ortam/altyapı; SLA, kuyruk ve kurallar veritabanındadır)
|--------------------------------------------------------------------------
*/

return [

    /* Bilet numarası öneki (`{ön ek}-000123`). */
    'ticket_prefix' => env('SUPPORT_TICKET_PREFIX', 'TKT'),

    /* Özel diskler (`filesystems.php`): ekler ve ham e-posta (.eml) kaynakları. */
    'disk' => 'support',
    'raw_disk' => 'support_raw',

    'webhook' => [
        'max_body_kb' => 25600,
        'tolerance_seconds' => (int) env('SUPPORT_WEBHOOK_TOLERANCE', 300),
    ],

    /*
     * Günlük özetlerin SLA uyumu, vadesi sonradan dolan talepleri de saymak için bu kadar gün geriye yeniden hesaplanır
     * (`support:aggregate-stats --settle`, günlük). En uzun çözüm hedefinin takvim günü karşılığından büyük olmalıdır.
     */
    'reports' => [
        'settle_days' => 21,
    ],

    /* Oran sınırları (istek/dakika). */
    'rate_limits' => [
        'portal_per_minute' => 30,
        'inbound_webhook_per_minute' => 120,
    ],

    'timezone' => env('SUPPORT_TIMEZONE'),

    /* Alıntı ayıracı kalıpları (5 dil): yanıt kırpıcı e-posta geçmişini bu satırlardan keser. */
    'quote_markers' => [
        'tr' => ['/^\d{1,2}[.\/]\d{1,2}[.\/]\d{2,4}.*tarihinde.*yazdı:?$/iu'],
        'en' => ['/^On .+ wrote:$/i'],
        'de' => ['/^Am .+ schrieb .+:$/iu'],
        'fr' => ['/^Le .+ a écrit\s?:$/iu'],
        'nl' => ['/^Op .+ schreef .+:$/iu'],
    ],

    /* Talep yaşam döngüsü varsayılanları (ayar sınıfı gelene dek tek kaynak; gün cinsinden). */
    'lifecycle' => [
        'reopen_window_days' => 14,
        'auto_close_resolved_days' => 7,
        'pending_reminder_days' => 3,
        'pending_auto_resolve_days' => 7,
        'spam_score_threshold' => 60,
        'max_body_length' => 100000,
    ],

    /* SLA hesap sınırları; uyarı yüzdesi politika kaydında tutulur (`SupportSlaPolicy`). */
    'sla' => [
        /* Bir aramada en çok bakılacak gün sayısı; hiç açık gün yoksa hesap takvim dakikasına düşer. */
        'max_lookahead_days' => 400,
    ],

    /* Spam sezgisi: çok dilli anahtar sözcükler (küçük harf, tam ifade). */
    'spam_keywords' => [
        'casino', 'viagra', 'cialis', 'crypto giveaway', 'bitcoin doubler', 'loan offer', 'seo services', 'backlinks',
        'kumar', 'bahis sitesi', 'kredi teklifi', 'takipçi satın',
        'kostenlos gewinnen', 'kredit angebot', 'gagner de l\'argent', 'prêt rapide', 'gratis winnen', 'snel geld',
    ],

    /* Otomatik yanıt (talep alındı onayı) koruması: backscatter ve posta bombasını sınırlar. */
    'autoresponder' => [
        'per_address_per_hour' => 1,
        /* false: kimliği hizalı doğrulanamayan e-posta göndericisine onay gitmez. */
        'acknowledge_unverified_email' => false,
    ],

    /*
     * Müşteriye görünen ajan adı: `first_name` (yalnız ilk ad), `full` (tam ad) veya `team` (ad gösterilmez; yalnız
     * "destek ekibi"). ERP ucu ajan kimliğini her durumda göndermez.
     */
    'agent_name_display' => env('SUPPORT_AGENT_NAME_DISPLAY', 'first_name'),

    /* KVKK/GDPR saklama: bu günden eski KAPALI talepler `support:prune` ile anonimleştirilir (silinmez). null = süresiz. */
    'retention' => [
        'days' => env('SUPPORT_RETENTION_DAYS') !== null ? (int) env('SUPPORT_RETENTION_DAYS') : null,
        /* Ham e-posta (.eml) dosyalarının ve süresi dolmuş erişim jetonlarının saklama süresi (gün). */
        'raw_email_days' => (int) env('SUPPORT_RAW_EMAIL_RETENTION_DAYS', 180),
    ],

    'erp' => [
        /* Üretimde istekler yalnız HTTPS ile kabul edilir (yerelde http://localhost çalışır). */
        'require_https' => (bool) env('SUPPORT_ERP_REQUIRE_HTTPS', env('APP_ENV') === 'production'),

        /* `urgent` öncelik ERP kanalından istenemez; false iken `high` değerine düşürülür. */
        'allow_urgent' => false,

        /* Gövde üst sınırı (bayt) ve `diagnostics` nesnesi üst sınırı (bayt). */
        'max_body_bytes' => 65536,
        'max_diagnostics_bytes' => 8192,

        /* Oran sınırları: IP başına dakikada; lisans başına saatte. */
        'limits' => [
            'per_ip_per_minute' => (int) env('SUPPORT_ERP_LIMIT_IP', 60),
            'invalid_per_ip_per_minute' => (int) env('SUPPORT_ERP_LIMIT_INVALID', 10),
            'new_ticket_per_license_hour' => (int) env('SUPPORT_ERP_LIMIT_NEW', 20),
            'reply_per_license_hour' => (int) env('SUPPORT_ERP_LIMIT_REPLY', 60),
            'read_per_license_hour' => (int) env('SUPPORT_ERP_LIMIT_READ', 240),
        ],

        'page_size' => 50,
    ],

    /* Genel destek portalı: talep formu, imzalı takip bağlantısı, memnuniyet anketi ve kaba kuvvet koruması. */
    'portal' => [
        /* Takip bağlantısının sabit ömrü (gün); kullanımla uzamaz. */
        'token_ttl_days' => (int) env('SUPPORT_PORTAL_TOKEN_TTL_DAYS', 30),

        /* Bağlantıdaki jetonun çereze çevrildiği tarayıcı oturumunun ömrü (dakika); jetonun kendi ömrünü uzatmaz. */
        'session_minutes' => (int) env('SUPPORT_PORTAL_SESSION_MINUTES', 240),

        /* "Taleplerimi bul" bağlantısının ömrü (saat) ve aranacak geçmiş (gün). */
        'lookup_ttl_hours' => 24,
        'lookup_window_days' => 90,

        /* Memnuniyet anketi bağlantısının ömrü (gün). */
        'csat_ttl_days' => 30,

        /* Turnstile kapalıyken formu kapat (fail-closed). Varsayılan: yalnız üretimde zorunlu; yerel/test serbest. */
        'require_turnstile' => (bool) env('SUPPORT_REQUIRE_TURNSTILE', env('APP_ENV') === 'production'),

        /* Formun çizilmesiyle gönderilmesi arasında en az beklenecek süre (saniye); botları eler. */
        'min_fill_seconds' => 3,

        'subject_max_length' => 190,
        'body_max_length' => 10000,

        /* Tek gönderimde en çok ek; boyut ve uzantı sınırları `inbound.attachments` ile ortaktır. */
        'max_attachments' => 5,

        /* Bilgi bankası önerisi: en az karakter ve en çok öneri. */
        'suggestions' => ['min_length' => 4, 'limit' => 5],

        /* Oran sınırları: pencere başına izin verilen deneme. */
        'limits' => [
            'contact_per_ip_10_minutes' => (int) env('SUPPORT_PORTAL_LIMIT_IP', 5),
            'contact_per_email_hour' => (int) env('SUPPORT_PORTAL_LIMIT_EMAIL', 3),
            'lookup_per_email_hour' => 3,
            'lookup_per_ip_hour' => 10,
            'reply_per_ticket_hour' => 20,
            'csat_per_ip_minute' => 20,
            'license_probe_per_ip_hour' => 10,
        ],
    ],

    /* Gelen e-posta (IMAP) hattı. */
    'inbound' => [
        /* Kapalıysa IMAP kutuları yoklanmaz (Filament formunda sürücü seçeneği de gizlenir). */
        'imap_enabled' => (bool) env('SUPPORT_IMAP_ENABLED', true),

        /* Kutu başına bir yoklamada okunacak en çok ileti; ardışık hata eşiğinde kutu pasifleşir. */
        'poll' => [
            'batch_size' => 50,
            /* Bir yoklamada indirilen ham iletilerin toplam bayt bütçesi; dolunca parti biter, kalanlar sonraki yoklamaya kalır. */
            'batch_max_bytes' => 104857600,
            'max_failures' => 5,
            'lock_seconds' => 120,
            'connect_timeout' => 15,
        ],

        /* Aynı göndericiden bir saatte bu sayının üstünde ileti döngü/sel sayılır (hizalı kimlik doğrulaması geçen gönderen için 10 katı). */
        'flood_limit_per_hour' => 30,

        /* Talep numarası (konu jetonu) ile iş parçacığı eşleşmesi hizalı DMARC/SPF/DKIM geçişi ister; sıralı numara tahmin edilebilir. */
        'require_authentication_for_subject_token' => (bool) env('SUPPORT_REQUIRE_AUTH_FOR_SUBJECT_TOKEN', true),

        /* `Authentication-Results` başlığına güvenilen `authserv-id` değerleri (virgülle); boşsa başlığı yazan her sunucu kabul edilir. */
        'trusted_authserv_ids' => array_values(array_filter(explode(',', (string) env('SUPPORT_TRUSTED_AUTHSERV_IDS', '')))),

        /* Ham ileti (.eml) üst sınırı (bayt); aşan ileti işlenmez, başarısız kaydedilir. */
        'max_raw_bytes' => 26214400,

        'attachments' => [
            'max_count' => 10,
            'max_bytes' => 10485760,
            'max_total_bytes' => 26214400,
            /* Yalnız bu uzantılar kabul edilir; içerik türü uzantıyla uyuşmalıdır. */
            'allowed_extensions' => [
                'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'pdf', 'txt', 'log', 'csv', 'json',
                'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'zip', 'eml',
            ],
            /* Dosya adının herhangi bir parçası bunlardan biriyse (ör. `a.php.jpg`) ek reddedilir. */
            'blocked_extensions' => [
                'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'pht', 'exe', 'dll', 'com', 'scr', 'msi', 'bat', 'cmd',
                'sh', 'bash', 'js', 'mjs', 'vbs', 'vbe', 'wsf', 'ps1', 'jar', 'hta', 'lnk', 'html', 'htm', 'xhtml', 'svg', 'swf', 'reg',
                'cpl', 'pif', 'app', 'apk', 'deb', 'rpm', 'dmg', 'iso', 'py', 'pl', 'rb',
            ],
        ],
    ],
];
