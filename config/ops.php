<?php

/*
|--------------------------------------------------------------------------
| Operasyon: portlar, güvenlik başlıkları, günlük, yedek ve hijyen (yalnız ortam/altyapı)
|--------------------------------------------------------------------------
*/

return [

    /* Bu uygulamanın kullandığı sabit portlar. Başka bir yazılımın (ERP/CRM dahil) portlarıyla çakışmaz. */
    'ports' => [
        'app' => 1113,
        'vite' => 5183,
        'reverb' => 8113,
        'meilisearch' => 7713,
        /* Yalnız uçtan uca testlerde: geçici ERP kopyası, ödeme/webhook kuklası ve test uygulama örneği. */
        'erp_copy' => 1114,
        'payment_stub' => 1115,
        'e2e_app' => 1116,
    ],

    /* Bu portlar başka bir ürüne aittir; yapılandırmada ve ortam şablonunda bulunamaz. */
    'reserved_foreign_ports' => [1112, 8080, 7700],

    'backup' => [
        'disk' => env('BACKUP_DISK', 'backups'),
        'compression' => env('BACKUP_COMPRESSION', 'gzip'),
        'retention' => [
            'daily' => (int) env('BACKUP_RETENTION_DAILY', 14),
            'weekly' => (int) env('BACKUP_RETENTION_WEEKLY', 8),
            'monthly' => (int) env('BACKUP_RETENTION_MONTHLY', 12),
        ],
        /* Geri yükleme doğrulaması için geçici veritabanı son eki. */
        'verify_db_suffix' => env('BACKUP_VERIFY_DB_SUFFIX', '_restore_check'),
        /* Doğrulama veritabanının tam adı (boşsa ana veritabanı adı + sonek). Üretim veritabanıyla aynı olamaz. */
        'verify_database' => env('BACKUP_VERIFY_DATABASE'),
        /* Yedeklenen bağlantı (boşsa varsayılan veritabanı bağlantısı). */
        'connection' => env('BACKUP_CONNECTION'),
        /*
        | Yedek dosyası şifreleme anahtarı: 32 bayt, `base64:` önekli. Boşsa şifreleme kapalıdır; üretimde
        | `ops:env:check` boş anahtarı reddeder. Üretmek için: php -r "echo 'base64:'.base64_encode(random_bytes(32));"
        */
        'encryption_key' => env('BACKUP_ENCRYPTION_KEY'),
        /* Dış araç yolları (PATH dışındaysa) ve araç zaman aşımı (sn). */
        'binaries' => [
            'mysqldump' => env('BACKUP_MYSQLDUMP_BINARY', 'mysqldump'),
            'mysql' => env('BACKUP_MYSQL_BINARY', 'mysql'),
            'tar' => env('BACKUP_TAR_BINARY', 'tar'),
        ],
        'timeout_seconds' => (int) env('BACKUP_TIMEOUT_SECONDS', 3600),
        /* Dosya yedeğinin kaynak kökü (içinde `private` ve `public` dizinleri aranır); boşsa `storage/app`. */
        'files_root' => env('BACKUP_FILES_ROOT'),
        /*
        | Panelden istenen yedek/doğrulama işlerinin kuyruğu. Uzun işler, `retry_after` değeri işçi zaman aşımından
        | büyük ayrı bir bağlantıda (`config/queue.php` -> `ops_long`) çalışır; ana kuyrukları meşgul etmez.
        */
        'queue' => [
            'connection' => env('BACKUP_QUEUE_CONNECTION', 'ops_long'),
            'name' => env('BACKUP_QUEUE_NAME', 'ops'),
        ],
    ],

    /* Sağlık denetimi sonuçlarının saklanma süresi (gün); süresi dolan satırlar budanır. */
    'health' => [
        'retention_days' => (int) env('OPS_HEALTH_RETENTION_DAYS', 14),
    ],

    /* Panelde görüntülenebilen günlük kanalları ve gösterilen satır sayısı (salt okunur; uygulama hata günlüğü dahil değil). */
    'logs' => [
        'channels' => ['security', 'ops'],
        'viewer_lines' => 500,
    ],

    'logging' => [
        /* Eşiği aşan sorgu/istek `slow` kanalına yazılır; 0 ölçümü kapatır. */
        'slow_query_ms' => (int) env('LOG_SLOW_QUERY_MS', 500),
        'slow_request_ms' => (int) env('LOG_SLOW_REQUEST_MS', 1500),

        /* Son 5 dakikadaki hata düzeyi günlük kaydı sayısı: eşikte uyarı / kritik (sağlık denetimi `error_rate`). */
        'error_rate_warning' => (int) env('LOG_ERROR_RATE_WARNING', 10),
        'error_rate_critical' => (int) env('LOG_ERROR_RATE_CRITICAL', 50),

        /* Günlük bağlamındaki bu anahtarların (büyük/küçük harf duyarsız, kısmi eşleşme) değeri maskelenir. */
        'masked_keys' => [
            'password', 'passwd', 'secret', 'token', 'authorization', 'cookie', 'api_key', 'apikey', 'private_key',
            'credential', 'signature', 'otp', 'recovery_code', 'card', 'cvv', 'iban',
        ],
        'mask' => '[gizlendi]',
    ],

    'security_headers' => [
        /* `enforce` uygular, `report-only` yalnız raporlar, `off` başlığı hiç yazmaz. */
        'csp_panel' => env('CSP_PANEL_MODE', 'enforce'),
        'csp_public' => env('CSP_PUBLIC_MODE', 'enforce'),
        /* Boşsa uygulamanın kendi `/csp-report` ucu kullanılır. */
        'csp_report_uri' => env('CSP_REPORT_URI'),
        /* CSP kaynak listelerine eklenen ek kökenler (virgülle ayrılmış), örn. CAPTCHA ve ödeme sağlayıcısı. */
        'extra_script_sources' => array_filter(array_map('trim', explode(',', (string) env('CSP_EXTRA_SCRIPT_SOURCES', '')))),
        'extra_frame_sources' => array_filter(array_map('trim', explode(',', (string) env('CSP_EXTRA_FRAME_SOURCES', '')))),
        /* Panel görselleri: varsayılan avatar yerel (satır içi SVG); yalnız ek görsel kökenleri gerekirse eklenir. */
        'panel_image_sources' => array_filter(array_map('trim', explode(',', (string) env('CSP_PANEL_IMAGE_SOURCES', '')))),
        /* Form gönderimi ve yönlendirme hedefleri: ödeme sağlayıcısının 3D Secure/ödeme sayfası kökenleri. */
        'extra_form_action_sources' => array_filter(array_map('trim', explode(',', (string) env('CSP_EXTRA_FORM_ACTION_SOURCES', '')))),
        'extra_connect_sources' => array_filter(array_map('trim', explode(',', (string) env('CSP_EXTRA_CONNECT_SOURCES', '')))),
        /* HSTS: 0 kapalı. Canlıda bir yıl; yalnız güvenli (HTTPS) isteklere yazılır. */
        'hsts_max_age' => (int) env('HSTS_MAX_AGE', env('APP_ENV') === 'production' ? 31536000 : 0),
        'hsts_preload' => (bool) env('HSTS_PRELOAD', false),
        'permissions_policy' => 'accelerometer=(), camera=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(self), usb=()',
    ],

    /*
    | Dağıtım (sıfır kesinti): sürüm dizinleri, paketleme ve üretim ortamı doğrulaması.
    | Sunucu betikleri ve şablonları `deploy/` altındadır; bu bölüm onların PHP tarafındaki eşidir.
    */
    'deploy' => [
        /* Sürüm dizinlerinin kökü (`releases/`, `shared/`, `current`). Komutlarda `--root` ile ezilir. */
        'root' => env('OPS_DEPLOY_ROOT'),

        /* Sürüm dizin adı kalıbı: `release-YYYYMMDDHHMMSS`. */
        'release_pattern' => '/^release-\d{14}$/',

        /* Budamadan sonra saklanacak sürüm sayısı. */
        'keep_releases' => (int) env('OPS_KEEP_RELEASES', 5),

        /* Paket çıktı dizini (proje köküne göre; sürüm denetimi dışıdır). */
        'package_directory' => 'dist',

        /*
        | Hijyen `export_ignore` listesine ek olarak pakete girmeyenler: sunucuya hiç inmemesi gereken
        | geliştirme, çalışma zamanı ve sır dosyaları. `*` içeren girdiler dosya adına, diğerleri kökten yola uygulanır.
        */
        'package_exclude' => [
            'node_modules', '.git', '.env', '.env.*', '.phpunit.result.cache',
            'storage', 'bootstrap/cache', 'public/hot', 'public/storage', 'test-results', 'playwright-report',
            '.run', '*.log', '*.sql', '*.sql.gz', '*.sql.zst', '*.tar.gz', '*.tar.zst', '*.pem', '*.key',
            'vendor/*/*/docs', 'vendor/*/*/doc',
        ],

        /*
        | Pakete girebilecek üst düzey girdiler (izin listesi): kökteki listede olmayan her şey, süzgeç kuralları ne
        | olursa olsun pakete girmez. `project:hygiene` kökte bunların dışında tanımsız girdi bulursa bildirir.
        */
        'package_roots' => [
            'app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes', 'storage', 'vendor',
            'artisan', 'composer.json', 'composer.lock', '.env.example', 'VERSION', '.htaccess',
        ],

        /*
        | Pakette bulunamayacak geliştirme bağımlılıkları: `vendor/composer/installed.json` içinde `dev: true`
        | işaretli paketler ya da bu adlardan biri varsa `ops:package` reddeder (üretim paketi `--staging` ile
        | temiz kopyada `composer install --no-dev` ile kurulur).
        */
        'forbidden_vendor_packages' => ['phpunit/phpunit', 'pestphp/pest', 'laravel/boost', 'larastan/larastan', 'fakerphp/faker', 'mockery/mockery'],

        /* Kuyruk işçisi zaman aşımı (sn): `retry_after` her zaman bunun en az 30 sn üstünde olmalıdır. */
        'worker_timeout' => (int) env('OPS_WORKER_TIMEOUT', 60),
        'retry_after_margin' => 30,

        /* Üretimde bulunması gereken PHP uzantıları (`ops:env:check --extensions`). */
        'php_extensions' => ['bcmath', 'ctype', 'curl', 'dom', 'fileinfo', 'gd', 'intl', 'mbstring', 'openssl', 'pdo_mysql', 'sodium', 'tokenizer', 'xml', 'zip'],

        /* Yedek yaşı uyarı eşiği (saat): son başarılı yedek bundan eskiyse `ops:env:check` uyarır. */
        'max_backup_age_hours' => (int) env('OPS_MAX_BACKUP_AGE_HOURS', 36),

        /* Pakete her durumda girer (dışlama listelerinden önce): ortam şablonu yeni anahtar karşılaştırması içindir. */
        'package_keep' => ['.env.example'],

        /* Zamanlayıcı dışında kuyruk işçilerinin çalıştırdığı kuyruklar (öncelik sırasıyla). */
        'queues' => ['critical', 'messages', 'webhooks', 'default', 'low', 'monitoring', 'monitoring-notify', 'ops'],

        /*
        | Zamanlayıcı kuyruk işçisi: süreç yöneticisi (Supervisor) olmayan, yalnız cron çalıştırılabilen barındırmada
        | (örn. cPanel) kuyruğu `schedule:run` her dakika boşaltır. Supervisor kurulu ortamda KAPALI kalır (çift işçi olmaz).
        */
        'scheduled_queue_worker' => (bool) env('OPS_SCHEDULED_QUEUE_WORKER', false),

        /* Sürüm geçişinden sonra çalıştırılan sunucu komutları (`--with-hooks`); boş girdi atlanır. */
        'hooks' => array_values(array_filter([
            env('OPS_HOOK_FPM_RELOAD'),
            env('OPS_HOOK_SUPERVISOR_RESTART'),
        ])),

        /*
        | Üretim ortamı doğrulaması (`ops:env:check`): dolu olması zorunlu anahtarlar. Sır değerleri yalnız
        | doluluk açısından denetlenir; değerleri hiçbir çıktıya yazılmaz.
        */
        'env_required' => [
            'APP_KEY', 'APP_URL', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD', 'TRUSTED_PROXIES',
            'LICENSE_SIGNING_KEYS_DIRECTORY', 'BACKUP_ENCRYPTION_KEY',
        ],

        /* İzinleri denetlenen ortam anahtarları: değer bir dosya/dizin yoludur. Üst sınır sekizlik izindir. */
        'secret_paths' => [
            'LICENSE_SIGNING_KEYS_DIRECTORY' => ['type' => 'directory', 'max_mode' => 0o700],
            'LICENSE_SIGNING_PASSPHRASE_FILE' => ['type' => 'file', 'max_mode' => 0o600],
        ],

        /* `.env` dosyasının izin üst sınırı (sekizlik). */
        'env_file_max_mode' => 0o640,
    ],

    /* Hijyen kuralları (`tests/Architecture` tarafından mekanik olarak denetlenir). */
    'hygiene' => [
        /* Dağıtım paketine girmeyen yollar: `.gitattributes` export-ignore ile birebir aynı olmalıdır. */
        'export_ignore' => [
            '.github', '.claude', '.cursor', '.agents', '.windsurf', '.devin', '.cascade', '.idea', '.vscode',
            '.zed', '.nova', '.codex', '.mcp.json', 'boost.json', 'AGENTS.md', 'CLAUDE.md', 'README.md',
            'CHANGELOG.md', 'auth.json', '.env.testing.example', '.editorconfig', '.npmrc', '.gitattributes',
            '.gitignore', '.styleci.yml', 'phpunit.xml', 'phpstan.neon', 'pint.json', 'playwright.config.js',
            'tests', 'e2e', 'deploy', 'dist', 'vite.config.js', 'package.json', 'package-lock.json', 'resources/js/dev',
            '*.md', '.DS_Store',
        ],
        /* Sürüm denetimine hiçbir zaman girmemesi gereken (`.gitignore` içinde bulunması zorunlu) yollar. */
        'gitignore_required' => [
            '.env', 'auth.json', '/vendor', '/node_modules', '/public/hot', '.DS_Store',
            '/.env.testing', '/storage/logs/*', '*.sql', '*.sql.gz', '*.tar.gz', '/test-results/', '/playwright-report/', '/e2e/.run', '/dist',
            '.claude/settings.local.json',
        ],
        /* Proje kökündeki `.md` dosyaları: yönlendirici README ve yapay zekâ kılavuzları (dağıtım dışı). */
        'allowed_markdown' => ['README.md', 'AGENTS.md', 'CLAUDE.md'],
        /* Yönetim dizinleri ana dizindedir; proje klasöründe bulunamaz. */
        'forbidden_directories' => ['docs', 'blueprints', 'progress', 'audit', 'qa', 'hatalar', 'backup', 'notes'],
        /* Marka/alan adı kökleri proje klasörü adından türetilir; buraya ortamdan eklenir. */
        'forbidden_literals' => array_filter(array_map('trim', explode(',', (string) env('OPS_FORBIDDEN_LITERALS', '')))),
    ],
];
