<?php

/*
|--------------------------------------------------------------------------
| Genel API (`/api/v1`, Sanctum kişisel erişim jetonu)
|--------------------------------------------------------------------------
| Sürümleme ve kullanım dışı bırakma kayıtları; varsayılan sınırlar ve jeton ömrü ortamdan değiştirilebilir.
*/

return [

    'versions' => [
        'v1' => ['status' => 'current'],
    ],

    /* API'nin tamamını açar/kapatır (kapalıyken kimlikli uçlar 503 döner). */
    'enabled' => (bool) env('API_ENABLED', true),

    /* Jeton ömrü (gün) ve izin verilen üst sınır. */
    'token_default_days' => (int) env('API_TOKEN_DEFAULT_DAYS', 90),
    'token_max_days' => (int) env('API_TOKEN_MAX_DAYS', 365),

    /* true ise her jeton için IP/CIDR izin listesi zorunludur. */
    'require_ip_allowlist' => (bool) env('API_REQUIRE_IP_ALLOWLIST', false),

    /* İstek sınırları: jeton başına dakikalık istek ve IP başına dakikalık başarısız kimlik doğrulama. */
    'rate_limit_per_minute' => (int) env('API_RATE_LIMIT_PER_MINUTE', 120),
    'auth_failure_limit_per_minute' => (int) env('API_AUTH_FAILURE_LIMIT_PER_MINUTE', 20),

    /* Sayfalama ve yineleme güvenliği. */
    'per_page_default' => 25,
    'per_page_max' => 100,
    'idempotency_ttl_hours' => 24,

    /* OpenAPI başvuru sayfası herkese açık mı? */
    'docs_public' => (bool) env('API_DOCS_PUBLIC', true),

    /* İstek günlüğü saklama süresi (gün). */
    'log_retention_days' => (int) env('API_LOG_RETENTION_DAYS', 30),

    /* Giden webhook'lar. `allow_insecure_targets` yalnız local/testing ortamında etkilidir (SSRF koruması üretimde kapanmaz). */
    'webhooks' => [
        'enabled' => (bool) env('API_WEBHOOKS_ENABLED', true),
        'max_endpoints' => (int) env('API_WEBHOOKS_MAX_ENDPOINTS', 10),
        'timeout_seconds' => 10,
        'disable_after_failures' => 20,
        'backoff_seconds' => [60, 300, 1800, 7200, 21600],
        'payload_retention_days' => 30,
        'delivery_retention_days' => 180,
        'allow_insecure_targets' => (bool) env('API_WEBHOOKS_ALLOW_INSECURE_TARGETS', false),
    ],

    /* Cloudflare Turnstile (API tarafı doğrulayıcı). Anahtarlar yalnız ortamdan gelir. */
    'turnstile' => [
        'enabled' => (bool) env('TURNSTILE_ENABLED', false),
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        /* `open`: Cloudflare'e ulaşılamazsa geçir; `closed`: reddet. */
        'fail_mode' => env('TURNSTILE_FAIL_MODE', 'closed'),
        /* Beklenen alan adları (virgülle ayrılır); boşsa uygulama adresinin alan adı. */
        'expected_hostnames' => array_values(array_filter(explode(',', (string) env('TURNSTILE_EXPECTED_HOSTNAMES', '')))),
    ],
];
