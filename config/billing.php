<?php

/*
|--------------------------------------------------------------------------
| Ödeme ve faturalandırma (yalnız ortam/altyapı; satıcı kimliği ve numara önekleri BillingSettings'tedir)
|--------------------------------------------------------------------------
| Sağlayıcı anahtarları yalnızca ortamdan okunur; hiçbir dosyaya yazılmaz. Geliştirmede sandbox kullanılır.
*/

return [

    'live_mode' => (bool) env('BILLING_LIVE_MODE', false),

    /* Para birimine göre ödeme sağlayıcısı yönlendirmesi (sağlayıcı anahtarı => para birimleri). */
    'gateway_routes' => [
        'iyzico' => ['TRY'],
        'stripe' => ['EUR', 'USD'],
    ],

    'gateways' => [
        'iyzico' => [
            'api_key' => env('IYZICO_API_KEY'),
            'secret_key' => env('IYZICO_SECRET_KEY'),
            'base_url' => env('IYZICO_BASE_URL', 'https://sandbox-api.iyzipay.com'),
            /* Barındırılan ödeme sayfasının kökeni (CSP `form-action`); boşsa `base_url` adresinden türetilir. */
            'redirect_origin' => env('IYZICO_REDIRECT_ORIGIN'),
            /* Sağlayıcıya tanıtılan sunucu çıkış IP'si (iade ve istek bağlamı olmayan çekimler); boşsa isteğin IP'si. */
            'server_ip' => env('IYZICO_SERVER_IP'),
            /* T.C. kimlik numarası bulunmayan (yabancı/kurumsal) alıcılar için iyzico'nun kabul ettiği belgeli yedek değer. */
            'fallback_identity_number' => env('IYZICO_FALLBACK_IDENTITY_NUMBER', '11111111111'),
        ],
        'stripe' => [
            'secret_key' => env('STRIPE_SECRET_KEY'),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
            'base_url' => 'https://api.stripe.com/v1',
            /* Barındırılan ödeme sayfasının kökeni (CSP `form-action`); özel ödeme alan adı kullanılıyorsa ortamdan değiştirilir. */
            'redirect_origin' => env('STRIPE_REDIRECT_ORIGIN') ?: 'https://checkout.stripe.com',
        ],
        /* Sağlayıcıya yapılan her HTTP çağrısının zaman aşımı (saniye). */
        'http_timeout_seconds' => 20,
    ],

    /* Raporlama para birimi (kur anlık görüntüsü bu birime çevrilir). */
    'reporting_currency' => env('BILLING_REPORTING_CURRENCY', 'EUR'),

    'order_ttl_minutes' => 1440,

    /* Genel ödeme sayfası: bot koruması (Cloudflare Turnstile) ve sözleşme/gizlilik bağlantıları. */
    'checkout' => [
        'turnstile' => [
            /* Anahtarlar API doğrulayıcısıyla ortaktır (`config/api.php`); yalnız ortamdan gelir. */
            'site_key' => env('TURNSTILE_SITE_KEY'),
            'secret_key' => env('TURNSTILE_SECRET_KEY'),
            /* Zorunlu olduğunda anahtar yoksa ödeme formu KAPALI kalır (güvenli taraf); üretimde varsayılan zorunludur. */
            /* Boş atama (`BILLING_REQUIRE_TURNSTILE=`) tanımsız sayılır: aksi halde `(bool) ''` üretimde korumayı sessizce kapatırdı. */
            'required' => filter_var(in_array(env('BILLING_REQUIRE_TURNSTILE'), [null, ''], true) ? env('APP_ENV') === 'production' : env('BILLING_REQUIRE_TURNSTILE'), FILTER_VALIDATE_BOOL),
        ],
        'terms_url' => env('BILLING_TERMS_URL'),
        'privacy_url' => env('BILLING_PRIVACY_URL'),
    ],

    /* Müşteri alanı: müşteri başına saatlik plan değişikliği sınırı. */
    'portal' => [
        'plan_changes_per_hour' => 5,
    ],

    'renewal_lead_days' => ['monthly' => 5, 'yearly' => 30],

    'dunning' => [
        'retry_days' => [1, 3, 5, 7],
        'suspend_after_days' => 14,
        'cancel_after_days' => 30,
    ],

    'entitlement_grace_days' => 3,
    'refund_window_days' => 14,

    'webhook' => [
        'tolerance_seconds' => 300,
        /* iyzico olayları yeniden denendiği için tekrar penceresi geniştir (1 gün); karar her zaman sağlayıcıdan yeniden okunur. */
        'iyzico_tolerance_seconds' => 86400,
        'max_body_bytes' => 1048576,
        'rate_limit_per_minute' => 300,
        'allowed_ips' => array_filter(array_map('trim', explode(',', (string) env('BILLING_WEBHOOK_ALLOWED_IPS', '')))),
    ],

    'events' => ['payload_retention_months' => 18],

    'oss' => ['enabled' => (bool) env('BILLING_OSS_ENABLED', false)],

    'pdf' => ['disk' => 'billing'],

    /* Satıcı ülkesi: yurt içi/yurt dışı vergi kararının dayanağı (ISO 3166-1 alpha-2). */
    'seller_country' => env('BILLING_SELLER_COUNTRY', 'TR'),

    /* Yurt içi alıcıya önerilen para birimi (ISO 4217); diğer alıcılara `reporting_currency` önerilir. */
    'domestic_currency' => env('BILLING_DOMESTIC_CURRENCY', 'TRY'),

    /* Yurt içi satış açık mı? E-belge süreci netleşene dek kapatılabilir. */
    'sell_domestic' => (bool) env('BILLING_SELL_DOMESTIC', true),

    /* Satıcı kimliği anlık görüntüsünün varsayılanları (fatura/sipariş belgelerine kopyalanır). Boş ad uygulama adına düşer. */
    'seller' => [
        'name' => env('BILLING_SELLER_NAME'),
        'tax_office' => env('BILLING_SELLER_TAX_OFFICE'),
        'tax_id' => env('BILLING_SELLER_TAX_ID'),
        'address' => env('BILLING_SELLER_ADDRESS'),
        'email' => env('BILLING_SELLER_EMAIL'),
        'phone' => env('BILLING_SELLER_PHONE'),
    ],

    /* Ardışık belge numaraları: `{önek}-{YYYY}-{sıra}`; önek marka adı içermez. */
    'numbering' => [
        'prefixes' => [
            'invoice' => env('BILLING_INVOICE_PREFIX', 'INV'),
            'credit_note' => env('BILLING_CREDIT_NOTE_PREFIX', 'CRN'),
            'order' => env('BILLING_ORDER_PREFIX', 'ORD'),
        ],
        'padding' => 6,
    ],

    /* Faturanın vade günü (kesim tarihinden itibaren); sipariş ödemesi anında tahsil edildiği için varsayılan 0. */
    'invoice_due_days' => 0,

    /* Orantılı (proration) hesap: bu tutarın (sipariş para biriminde) altındaki orantılı bedel sıfırlanır. */
    'proration' => ['min_amount' => '1.0000'],

    /* Vergi no doğrulama (VIES). */
    'tax' => [
        'vies_url' => env('BILLING_VIES_URL', 'https://ec.europa.eu/taxation_customs/vies/rest-api/ms'),
        'vies_timeout_seconds' => 5,
    ],

    /* Kur kaynağı ve güncellik sınırı; kurlar yalnız raporlama içindir, fiyat çevirisinde kullanılmaz. */
    'exchange_rates' => [
        'tcmb_url' => env('BILLING_TCMB_URL', 'https://www.tcmb.gov.tr/kurlar/today.xml'),
        'tcmb_field' => 'ForexSelling',
        'pivot_currency' => 'TRY',
        'max_age_days' => 5,
        'http_timeout_seconds' => 10,
    ],
];
