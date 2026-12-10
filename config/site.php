<?php

/*
|--------------------------------------------------------------------------
| Herkese açık site (CMS) — yalnız ortam/altyapı
|--------------------------------------------------------------------------
| İçerik, menü, form alıcıları ve çok dilli SEO alanları veritabanı/`SiteSettings` ayarındadır.
*/

return [

    /*
     * Dil değiştirici: yolu dil-nötr olup dili `?lang=` ile seçen alanlar (rota adı öneki; ilk eşleşen geçerlidir).
     * `landing`: imzalı/belirteçli adresten ya da form yanıtından başka dile geçişte gidilen giriş sayfası.
     * `keep`: dil değişirken korunan güvenli sorgu parametreleri. `private_query`: adresi kişiye özel yapan parametreler.
     */
    'language_switcher' => [
        'areas' => [
            'billing.checkout' => ['landing' => 'billing.checkout', 'keep' => ['plan', 'period', 'currency', 'coupon', 'modules']],
            'billing.pay' => ['landing' => 'billing.checkout', 'keep' => []],
            'support.portal.' => ['landing' => 'support.portal.home', 'keep' => ['ref', 'rating']],
            'status.' => ['landing' => 'status.show', 'keep' => []],
        ],
        'private_query' => ['signature', 'token'],
    ],

    /* Yol segmentleri (dil nötr İngilizce; dil öneki ayrıca `locales.php`'den gelir). */
    'segments' => [
        'blog' => 'blog',
        'pricing' => 'pricing',
        'compare' => 'compare',
        'search' => 'search',
    ],

    /*
     * Slug olarak kullanılamayan ilk yol parçaları: panel, API, teknik uçlar ve sabit site uçları
     * (sayfa yakalayıcıdan ÖNCE kayıtlı her üst düzey rota burada olmalıdır). `index` Markdown dil kökü ikizidir
     * (`/index.md`). Desteklenen her dil kodu (SlugGuard içinde), lisans API öneki ve hesap ekranı slug'ları
     * (`config/accounts.php`) da ayrıca ayrılmış sayılır (`PanelPath::sharedSegments()`).
     */
    'reserved_segments' => [
        'admin', 'api', 'livewire', 'build', 'storage', 'pwa', 'up', 'search', 'forms', 'sitemaps',
        'feed', 'sw.js', 'manifest.webmanifest', '.well-known', '_preview', '_design', 'hooks', 'sitemap.xml',
        'index', 'billing', 'checkout', 'pay', 'account', 'support', 'status', 'health', 'license', 'preferences',
        'csp-report', 'security.txt', 'favicon.ico',
        // Sunucu şablonundaki (`deploy/nginx`) sabit önekler: Reverb vekili (`app`, `apps`) ve statik hata sayfaları (`errors`).
        'app', 'apps', 'errors',
    ],

    /* Sayfa hiyerarşisinin en çok derinliği (kök = 1). */
    'max_page_depth' => 3,

    /* Slug en çok uzunluğu (veritabanı kolonu ile aynı). */
    'max_slug_length' => 120,

    /*
     * `APP_URL` ve panelden girilen site adresi dışında kabul edilecek `Host` adları (virgülle; örn. `www` olmayan biçim).
     * Alt alan adları kendiliğinden güvenilir sayılmaz (`App\Support\Seo\TrustedHosts`).
     */
    'trusted_host_aliases' => env('TRUSTED_HOST_ALIASES', ''),

    /* Önizleme bağlantılarının geçerlilik süresi (dakika). */
    'preview_ttl_minutes' => 30,

    /* Yönlendirme hedefi olarak izin verilen dış alan adları; boş = yalnız site içi hedefler. */
    'redirect_allowed_hosts' => [],

    /* Sürüm geçmişi: içerik/dil başına tutulan son sürüm sayısı (yayımlanan sürümler her zaman korunur). */
    'revisions_keep' => 50,

    /* Dakikada okunan kelime sayısı; tanımsız dil `default` değerini kullanır. */
    'reading_words_per_minute' => [
        'default' => 200,
        'tr' => 180,
    ],

    /* Genel site formları. */
    'forms' => [
        'rate_limit_per_minute' => 5,
        'retention_days' => 365,
        /* Turnstile bileşen betiği adresi (https); boşsa `FormCaptcha::DEFAULT_SCRIPT_URL` kullanılır. Tek okuma noktası `FormCaptcha::configuredScriptUrl()`. */
        'turnstile_script_url' => env('TURNSTILE_SCRIPT_URL'),
    ],

    /*
     * Sunucu tarafı sayfa önbelleği (`App\Site\Rendering\Cache\PageCache`): çizilmiş HTML/Markdown yanıtları ayrı `page`
     * önbellek deposunda tutulur. Anahtar; dil, yol, içerik türü, derleme kimliği ve `SeoEpoch` sayacını içerir; içerik,
     * menü ya da ayar değişince sayaç artar ve eski girdiler kendiliğinden ölür. `ttl` yalnız depo temizliği içindir.
     */
    'page_cache' => [
        'enabled' => (bool) env('PAGE_CACHE_ENABLED', true),
        'store' => env('PAGE_CACHE_STORE', 'page'),
        'ttl' => (int) env('PAGE_CACHE_TTL', 86400),
        /* Önbellek nesli: artırılınca tüm eski girdiler geçersiz olur (yanlış üretilmiş sayfaları sunucuya dokunmadan atmak için). */
        'generation' => 4,
        /*
         * Yalnız izleme amaçlı sorgu parametreleri: sayfa gövdesini değiştirmez, bu yüzden önbellek kararında yok sayılır
         * (her farklı `?utm_x=` değeri önbelleği atlayıp sayfayı yeniden çizmesin). Sonu `*` olan öğe önek eşleşmesidir.
         */
        'ignored_query' => ['utm_*', 'gclid', 'gbraid', 'wbraid', 'fbclid', 'msclkid', 'dclid', 'yclid', 'twclid', 'ttclid', 'li_fat_id', 'mc_cid', 'mc_eid', '_ga', '_gl'],
    ],

    /* 404 sayacı: kayıt saklama süresi (gün) ve en çok satır sayısı (aşılınca yeni yol kaydedilmez). */
    'not_found' => [
        'retention_days' => 90,
        'max_rows' => 10000,
    ],

    'search' => [
        'min_chars' => 2,
        'limit_per_type' => 10,
        /* Sorgu günlüğü: kayıt saklama süresi (gün) ve en çok satır sayısı (aşılınca yeni sorgu kaydedilmez; var olanlar sayılır). */
        'query_log' => [
            'retention_days' => 90,
            'max_rows' => 10000,
        ],
    ],
];
