<?php

/*
|--------------------------------------------------------------------------
| SEO ve GEO yapılandırması
|--------------------------------------------------------------------------
| Yapay zekâ tarayıcı kayıt defteri, korunan yollar ve GEO metin dosyası sınırları.
| Tarayıcı belirteçleri sık değişir: liste burada tutulur, güncellemek kod değişikliği gerektirmez.
*/

return [

    // Her robots.txt grubunda kapalı tutulan yollar (API, geçici çıktılar ve form uçları: ana dilde önek yok, diğer dillerde dil öneki var). Yönetim paneli yolu burada yazılmaz:
    // panel yapılandırmasından okunur (PwaSurface::panelPath()) ve robots.txt'ye otomatik eklenir.
    'disallowed_paths' => ['/api', '/livewire', '/storage/exports', '/_preview', '/forms/', '/*/forms/'],

    // Yönetim paneline ek olarak X-Robots-Tag: noindex, nofollow gönderilen yol kalıpları (Request::is biçimi).
    'noindex_paths' => ['api/*', '_preview/*'],

    // Site haritası rotasının adı; rota kayıtlıysa robots.txt'ye Sitemap satırı yazılır (genel site rotaları W5).
    'sitemap_route' => 'sitemap',

    // IndexNow: toplu bildirim uç noktası ve tekilleştirme penceresi (saniye). Anahtar ayardadır, burada değil.
    'indexnow' => [
        'endpoint' => env('INDEXNOW_ENDPOINT', 'https://api.indexnow.org/indexnow'),
        'window_seconds' => 60,
        'batch_limit' => 1000,
    ],

    // Kimliksiz metin dosyası uçları için IP başına dakikalık istek sınırı.
    'throttle_per_minute' => (int) env('SEO_THROTTLE_PER_MINUTE', 600),

    // Üretilen GEO dosyalarının önbellek süresi (saniye): HTTP ve uygulama önbelleği.
    'cache_seconds' => 3600,
    'stale_while_revalidate_seconds' => 86400,

    // llms-full.txt için üst sınır (bayt); aşılırsa bölümler sırayla kesilir.
    'llms_full_max_bytes' => 2 * 1024 * 1024,

    // Sürüm geçmişinde dosya başına tutulan en çok kayıt sayısı.
    'versions_keep' => 50,

    // Panelden eklenebilen özel .txt dosyası üst sınırı.
    'custom_files_max' => 25,

    // Bu yollar sabit dosyalara aittir; özel dosya olarak yeniden eklenemez.
    'reserved_paths' => [
        'robots.txt', 'llms.txt', 'llms-full.txt', 'humans.txt',
        '.well-known/security.txt', 'security.txt', 'ads.txt', 'app-ads.txt',
    ],

    // Dil varyantı dosyalarının dizinleri (`llms/en.txt`); özel dosya bu yolları ele geçiremez.
    'reserved_prefixes' => ['llms/', 'llms-full/'],

    // Elle girilen JSON-LD için izinli `@context` değerleri (sondaki eğik çizgi önemsizdir).
    'jsonld_contexts' => ['https://schema.org', 'http://schema.org'],

    // JSON-LD doğrulayıcısının zorunlu alan tablosu (ağ gerektirmez).
    'schema_required' => [
        'Article' => ['headline', 'image', 'datePublished', 'author'],
        'Product' => ['name', 'offers'],
        'BreadcrumbList' => ['itemListElement'],
        'FAQPage' => ['mainEntity'],
        'LocalBusiness' => ['name', 'address'],
        'Organization' => ['name', 'url'],
    ],

    /*
    | Yapay zekâ tarayıcı kayıt defteri.
    | purpose: training (model eğitimi), search (yanıt/arama dizini), user_action (kullanıcı isteğiyle çeker).
    | default: allow | disallow | null (null: "ai_crawler_default" ayarı geçerli olur).
    */
    'ai_crawlers' => [
        ['token' => 'GPTBot', 'owner' => 'OpenAI', 'purpose' => 'training', 'docs_url' => 'https://platform.openai.com/docs/bots', 'default' => null],
        ['token' => 'ClaudeBot', 'owner' => 'Anthropic', 'purpose' => 'training', 'docs_url' => 'https://support.anthropic.com/en/articles/8896518', 'default' => null],
        ['token' => 'Google-Extended', 'owner' => 'Google', 'purpose' => 'training', 'docs_url' => 'https://developers.google.com/search/docs/crawling-indexing/overview-google-crawlers', 'default' => null],
        ['token' => 'Applebot-Extended', 'owner' => 'Apple', 'purpose' => 'training', 'docs_url' => 'https://support.apple.com/en-us/119829', 'default' => null],
        ['token' => 'CCBot', 'owner' => 'Common Crawl', 'purpose' => 'training', 'docs_url' => 'https://commoncrawl.org/ccbot', 'default' => null],
        ['token' => 'Meta-ExternalAgent', 'owner' => 'Meta', 'purpose' => 'training', 'docs_url' => 'https://developers.facebook.com/docs/sharing/webmasters/web-crawlers', 'default' => null],
        ['token' => 'Bytespider', 'owner' => 'ByteDance', 'purpose' => 'training', 'docs_url' => 'https://bytedance.com', 'default' => null],
        ['token' => 'Amazonbot', 'owner' => 'Amazon', 'purpose' => 'training', 'docs_url' => 'https://developer.amazon.com/amazonbot', 'default' => null],
        ['token' => 'cohere-ai', 'owner' => 'Cohere', 'purpose' => 'training', 'docs_url' => 'https://cohere.com', 'default' => null],
        ['token' => 'Diffbot', 'owner' => 'Diffbot', 'purpose' => 'training', 'docs_url' => 'https://docs.diffbot.com/docs/getting-started-with-diffbot-crawler', 'default' => null],
        ['token' => 'OAI-SearchBot', 'owner' => 'OpenAI', 'purpose' => 'search', 'docs_url' => 'https://platform.openai.com/docs/bots', 'default' => 'allow'],
        ['token' => 'Claude-SearchBot', 'owner' => 'Anthropic', 'purpose' => 'search', 'docs_url' => 'https://support.anthropic.com/en/articles/8896518', 'default' => 'allow'],
        ['token' => 'PerplexityBot', 'owner' => 'Perplexity', 'purpose' => 'search', 'docs_url' => 'https://docs.perplexity.ai/guides/bots', 'default' => 'allow'],
        ['token' => 'Applebot', 'owner' => 'Apple', 'purpose' => 'search', 'docs_url' => 'https://support.apple.com/en-us/119829', 'default' => 'allow'],
        ['token' => 'DuckAssistBot', 'owner' => 'DuckDuckGo', 'purpose' => 'search', 'docs_url' => 'https://duckduckgo.com/duckduckgo-help-pages/results/duckassistbot', 'default' => 'allow'],
        ['token' => 'MistralAI-User', 'owner' => 'Mistral AI', 'purpose' => 'user_action', 'docs_url' => 'https://docs.mistral.ai', 'default' => 'allow'],
        ['token' => 'ChatGPT-User', 'owner' => 'OpenAI', 'purpose' => 'user_action', 'docs_url' => 'https://platform.openai.com/docs/bots', 'default' => 'allow'],
        ['token' => 'Claude-User', 'owner' => 'Anthropic', 'purpose' => 'user_action', 'docs_url' => 'https://support.anthropic.com/en/articles/8896518', 'default' => 'allow'],
        ['token' => 'Perplexity-User', 'owner' => 'Perplexity', 'purpose' => 'user_action', 'docs_url' => 'https://docs.perplexity.ai/guides/bots', 'default' => 'allow'],
    ],

];
