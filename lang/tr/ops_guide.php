<?php

/*
| Operatör kurulum rehberi: yönetim paneli sayfası, `php artisan ops:guide` çıktısı ve blueprints kopyası aynı metinleri kullanır.
| Burada hiçbir sır değeri bulunmaz; yalnız anahtar adları, komutlar ve adımlar yazılıdır.
*/

return [
    'navigation' => 'Kurulum Rehberi',
    'title' => 'Operatör Kurulum Rehberi',
    'description' => 'Canlı kurulum için gerekli ortam anahtarları, sağlayıcı adresleri, doğrulama komutları, süreç yönetimi, yedekleme, anahtar yönetimi ve son kontrol listesi.',
    'page' => [
        'command_hint' => 'Aynı içerik terminalde: :command',
    ],
    'command' => [
        'invalid_locale' => 'Desteklenmeyen dil: :locale',
        'invalid_format' => 'Desteklenmeyen biçim: :format (markdown ya da text kullanın)',
        'written' => 'Rehber yazıldı: :path',
        'unwritable' => 'Rehber dosyası yazılamadı: :path',
    ],

    'sections' => [
        'requirements' => ['title' => 'Gereksinimler', 'intro' => 'Kuruluma başlamadan önce sunucuda hazır olması gerekenler.'],
        'environment' => ['title' => 'Ortam Anahtarları', 'intro' => 'Sunucudaki .env dosyasında doldurulacak anahtarlar. Değerler yalnız sunucuda tutulur; bu rehber değer içermez.'],
        'webhooks' => ['title' => 'Sağlayıcı Adresleri', 'intro' => 'Ödeme, e-posta ve SMS sağlayıcılarının kendi panellerinde tanımlayacağınız geri çağrı adresleri.'],
        'verification' => ['title' => 'Doğrulama Komutları', 'intro' => 'Anahtarları girdikten sonra sırasıyla çalıştırın; hiçbiri değer yazdırmaz.'],
        'processes' => ['title' => 'Süreçler, Zamanlayıcı ve Web Sunucusu', 'intro' => 'Kuyruk işçileri, zamanlayıcı ve gerçek zamanlı kanal Supervisor ile çalışır; şablonlar depodaki deploy dizinindedir.'],
        'backups' => ['title' => 'Yedekleme', 'intro' => 'Gece yedeği zamanlayıcıyla alınır; geri yükleme doğrulaması haftalık çalışır.'],
        'keys' => ['title' => 'Anahtar Yönetimi', 'intro' => 'Uygulama, lisans imzası ve yedek şifreleme anahtarlarının üretimi, saklanması ve döndürülmesi.'],
        'security' => ['title' => 'Güvenlik Başlıkları ve Keşif Dosyaları', 'intro' => 'İçerik güvenliği politikası, security.txt, ads.txt ve Android doğrulama dosyası kararları.'],
        'checklist' => ['title' => 'Yayın Öncesi Kontrol Listesi', 'intro' => 'Hepsi tamamlanmadan siteyi herkese açmayın.'],
    ],

    'requirements' => [
        'extensions' => 'Gerekli PHP uzantıları: :list.',
        'steps' => [
            'PHP 8.5, MySQL 8.4 (en az 8.0.16), Nginx ile PHP-FPM, Supervisor, Node.js ve Chromium (fatura PDF dosyaları için) kurulu olmalıdır.',
            'Tek bir alan adı ve geçerli bir HTTPS sertifikası hazırlanır; uygulama sürüm dizinlerinden (releases, shared, current) çalışır.',
            'Sır içeren hiçbir değer depoya, pakete ya da bu rehbere yazılmaz; yalnızca sunucudaki .env dosyasında (izin 0640) durur.',
            'İlk kurulumda deploy/env.production.example şablonu .env olarak kopyalanır ve aşağıdaki gruplar doldurulur.',
        ],
    ],

    'env' => [
        'app' => ['title' => 'Uygulama', 'note' => 'Kimlik ve adres. APP_KEY bir kez üretilir. TRUSTED_PROXIES Nginx arkasında zorunludur; tüm vekilleri açan yıldız kabul edilmez. TRUSTED_HOST_ALIASES, APP_URL ve site adresi dışında kabul edilecek ana makine adlarını (virgülle) listeler; alt alan adlarına kendiliğinden güvenilmez.'],
        'database' => ['title' => 'Veritabanı', 'note' => 'Yalnız bu uygulamaya ait bir MySQL veritabanı ve kullanıcı. Test veritabanı adı üretimde kabul edilmez.'],
        'mail' => ['title' => 'E-posta (SMTP)', 'note' => 'Giden e-posta. Üretimde log sürücüsü reddedilir. Kimlik bilgileri panelden de şifreli girilebilir.'],
        'imap' => ['title' => 'Geri Dönüş Kutusu (IMAP)', 'note' => 'Bounce ve şikayet iletilerini okuyan kutu. Sunucu ve kullanıcı boşsa kutu kapalı sayılır.'],
        'sms' => ['title' => 'SMS (NetGSM ve Twilio)', 'note' => 'Türkiye numaraları NetGSM ile gider. Yurt dışı numaralar için SMS_INTERNATIONAL_DRIVER kullanılır. Üretimde SMS_DRIVER değeri auto olmalıdır.'],
        'iyzico' => ['title' => 'iyzico', 'note' => 'Türk lirası ödemeleri. Canlıya geçerken IYZICO_BASE_URL canlı adrese çevrilir. IYZICO_SERVER_IP, sağlayıcıya tanıtılan sunucu çıkış adresidir.'],
        'stripe' => ['title' => 'Stripe ve Canlı Kip', 'note' => 'Euro ve dolar ödemeleri. BILLING_LIVE_MODE yalnız canlı anahtarlar girildikten sonra açılır; anahtar türü ile kip uyuşmazsa billing:check-config hata verir.'],
        'reverb' => ['title' => 'Gerçek Zamanlı Kanal (Reverb)', 'note' => 'Panel bildirimleri ve canlı pano. Tarayıcı REVERB_HOST ve REVERB_PORT ile Nginx üzerinden bağlanır; Reverb süreci REVERB_SERVER_* değerleriyle yerelde dinler.'],
        'meilisearch' => ['title' => 'Arama (Meilisearch)', 'note' => 'Üretimde SCOUT_DRIVER değeri meilisearch olmalıdır. Anahtar yalnız sunucuda tutulur; geliştirmede veritabanı sürücüsü yeterlidir.'],
        'turnstile' => ['title' => 'Bot Doğrulaması (Turnstile)', 'note' => 'Form ve ödeme sayfalarında kullanılır. Kaynakların içerik güvenliği politikasına eklenmesi gerekir (CSP bölümüne bakın).'],
        'pdf' => ['title' => 'PDF Üretimi (Chromium)', 'note' => 'Fatura PDF dosyaları Chromium ile üretilir. Yollar PATH dışındaysa buradan verilir. Kök olmayan kullanıcıyla çalışan kapsayıcılarda LARAVEL_PDF_NO_SANDBOX gerekebilir.'],
        'secrets' => ['title' => 'Yedek ve Lisans Anahtarları', 'note' => 'Yedek şifreleme anahtarı ve lisans imza anahtarlarının dizini. Hepsi sürüm dizininin dışında, yalnız hizmet kullanıcısının okuyabildiği yerde durur.'],
        'csp' => ['title' => 'İçerik Güvenliği Politikası', 'note' => 'Panel ve herkese açık site kipleri ayrıdır: enforce, report-only veya off. Yapılandırılmış Turnstile ve etkin ödeme sağlayıcısının kökeni kendiliğinden eklenir; ek kökenler virgülle ayrılır.'],
    ],

    'webhooks' => [
        'note' => 'Adresler bu kurulumun kök adresinden üretilir. İmza doğrulaması her uçta zorunludur; paylaşılan sır değerlerini sağlayıcı panelinde ve .env dosyasında aynı girin.',
        'iyzico' => 'iyzico ödeme bildirimi',
        'stripe' => 'Stripe olay bildirimi (imza sırrı STRIPE_WEBHOOK_SECRET)',
        'mailgun' => 'Mailgun teslim ve geri dönüş olayları (COMMS_HOOK_MAILGUN_SIGNING_KEY)',
        'postmark' => 'Postmark teslim ve geri dönüş olayları (COMMS_HOOK_POSTMARK_TOKEN)',
        'twilio' => 'Twilio SMS teslim raporu (NetGSM raporları zamanlayıcıyla çekilir, adres gerekmez)',
        'support_inbound' => 'Destek gelen kutusu: posta sağlayıcısının ilettiği iletiler (kutu kimliği panelde görünür)',
        'csp_report' => 'Tarayıcıların içerik güvenliği ihlal raporu (kendi sunucunuz; tanım gerekmez)',
    ],

    'blocks' => [
        'verification' => 'Önerilen sıra:',
        'processes' => 'Depodaki şablonlar (yer tutucuları sunucuya göre doldurun):',
        'backups' => 'Komutlar:',
        'keys' => 'Komutlar:',
    ],
    'commands' => [
        'env_check' => 'Üretim .env dosyasını doğrular (zorunlu anahtarlar, izinler, portlar, uzantılar)',
        'billing_check' => 'Ödeme sağlayıcısı anahtarlarını, canlı veya test kipi uyumunu, beş dildeki koşul ve gizlilik sayfalarını ve yönlendirme kökenini denetler',
        'health' => 'Veritabanı, kuyruk, zamanlayıcı, disk ve diğer sağlık denetimlerini çalıştırır',
        'license_keys' => 'Lisans imza anahtarlarının varlığını ve çözülebilirliğini denetler',
        'backup_verify' => 'Son yedeği boş bir doğrulama veritabanına yükleyip sayımlarla sınar',
        'lang_check' => 'Beş dilin çeviri dosyalarının eksiksiz ve tutarlı olduğunu denetler',
        'security_txt' => 'security.txt iletişimini destek e-postasından doldurup yayına açar (yalnız boş alanları yazar)',
    ],
    'files' => [
        'supervisor' => 'Kuyruk işçileri (ana, izleme, uzun işler) ve Reverb süreçleri',
        'cron' => 'Zamanlayıcı: her dakika schedule:run',
        'nginx' => 'Web sunucusu: HTTPS, başlıklar, statik varlıklar, Reverb vekili',
        'php_fpm' => 'PHP-FPM havuzu',
        'php_ini' => 'Üretim PHP ayarları',
        'env' => 'Üretim ortam şablonu',
        'deploy' => 'Sıfır kesintili dağıtım betiği',
        'rollback' => 'Önceki sürüme dönüş betiği',
        'keys_setup' => 'Lisans imza anahtarlarını kalıcı dizinde kuran betik',
    ],
    'backup_commands' => [
        'backup' => 'Veritabanı ve dosya yedeği alır (zamanlayıcı her gece 02:10 civarında çalıştırır)',
        'prune' => 'Saklama politikasına göre eski yedekleri listeler (kaldırmak için bayrağı çıkarın)',
        'verify' => 'Yedeği doğrulama veritabanına yükleyip sınar (haftalık zamanlanmıştır)',
        'restore' => 'Yedeği hedef veritabanına geri yükler; canlıya yazmak için ek onay bayrakları gerekir',
    ],
    'key_commands' => [
        'generate' => 'Yeni lisans imza anahtar çifti üretir',
        'status' => 'Etkin ve emekli anahtarları listeler',
        'rotate' => 'Yeni anahtara geçer; eski anahtar geçiş süresince geçerli kalır',
        'retire' => 'Belirtilen anahtarı emekli eder',
        'reencrypt' => 'APP_KEY döndürüldükten sonra tüm şifreli verileri yeniden şifreler (önce deneme çalıştırması)',
    ],

    'processes_notes' => [
        'heading' => 'Süreç Notları',
        'steps' => [
            'Ana kuyruk işçisi kritik, mesaj, webhook, varsayılan ve düşük öncelikli kuyrukları sırasıyla işler; izleme ve uzun işler ayrı işçilerdedir.',
            'Zamanlayıcı yalnız bir cron satırıyla çalışır; ops:health her dakika koşar ve zamanlayıcının canlılık kanıtıdır.',
            'Dağıtım sonrası işçileri yeniden başlatın; aksi halde eski kod çalışmaya devam eder.',
            'Nginx tarafında HSTS tek kaynaktır; uygulamanın gönderdiği HSTS başlığı gizlenir.',
        ],
    ],
    'backups_notes' => [
        'heading' => 'Yedekleme Notları',
        'steps' => [
            'BACKUP_ENCRYPTION_KEY üretimde zorunludur ve yedeklerden ayrı bir güvenli yerde de saklanır; kaybolursa şifreli yedekler açılamaz.',
            'BACKUP_DIRECTORY uygulama dizininin dışında, yalnız hizmet kullanıcısının erişebildiği bir dizindir.',
            'Yedeği yalnız geri yükleme doğrulaması başarıyla geçtiyse güvenilir sayın; sonucu panelde Sistem Sağlığı sayfasından izleyin.',
        ],
    ],
    'keys_notes' => [
        'heading' => 'Anahtar Notları',
        'steps' => [
            'APP_KEY döndürülürken eski değer APP_PREVIOUS_KEYS içine eklenir; şifreli veriler okunmaya devam eder. Eski değeri, licensing:keys:reencrypt komutu hatasız bitmeden kaldırmayın.',
            'Lisans imza özel anahtarları sürüm dizininin dışında kalıcı bir dizindedir (deploy/scripts/keys-setup.sh). Genel anahtarı ürün tarafına yalnız yayın sürecinde verin.',
            'Anahtarları depoya, sohbet ortamlarına ya da e-postaya koymayın; sızdığından şüphelenilen her anahtar derhal döndürülür.',
            'Ödeme, SMS ve e-posta sağlayıcı sırları yalnız sunucudaki .env dosyasındadır; sağlayıcı panelinde yetkileri en dar düzeyde tutun.',
        ],
    ],

    'security_headers' => [
        'heading' => 'İçerik Güvenliği Politikası (CSP)',
        'steps' => [
            'Panel için CSP_PANEL_MODE ve herkese açık site için CSP_PUBLIC_MODE varsayılan olarak enforce kipindedir.',
            'Herkese açık sayfalar önbelleğe alındığı için sayfa içi stiller özetle (hash) izinlenir; önbelleğe alınmayan sayfalar (destek, durum, çevrimdışı sayfa) istek başına nonce kullanır.',
            'Panel Filament ve Alpine nedeniyle satır içi betik ve stile ihtiyaç duyar; object, base, form ve frame kısıtları yine uygulanır.',
            'Yeni bir dış kaynak (Turnstile, ödeme sağlayıcısı) eklerken ilgili CSP_EXTRA_* anahtarını doldurun; ihlaller security günlüğünde csp_violation olarak görünür ve /csp-report ucundan toplanır.',
        ],
    ],
    'discovery_files' => [
        'heading' => 'Keşif Dosyaları',
        'steps' => [
            'security.txt: php artisan ops:security-txt:enable iletişimi Genel Ayarlardaki destek e-postasından doldurur, bitiş tarihini bir yıl içinde belirler ve dosyayı etkinleştirir. Sonradan Ayarlar altında SEO sayfasından düzenlenir; bitiş tarihi dolmadan yöneticilere bildirim gider.',
            'ads.txt ve app-ads.txt bilinçli olarak kapalıdır: bu site reklam göstermez ve reklam satıcısı yetkilendirmesi yapmaz. Boş dosya yayımlamak yerine uç 404 döner; reklam başladığında SEO sayfasından açılır.',
            'assetlinks.json: Android uygulama (TWA) paket adı ve imza parmak izi PWA ayarlarından girilir; uç yalnız dolu ayarla içerik döndürür. Parmak izini Play Console uygulama imzalama sayfasından alın.',
        ],
    ],

    'checklist' => [
        'heading' => 'Kontrol Listesi',
        'steps' => [
            'ops:env:check --extensions --strict hatasız ve uyarısızdır.',
            'billing:check-config temizdir; iyzico ve Stripe ile gerçek bir kart denemesi ve iade sınanmıştır.',
            'Sağlayıcı geri çağrı adresleri tanımlıdır ve her biri için bir test olayı Ödeme Olayları listesinde görünür.',
            'SMTP ile bir test e-postası ve NetGSM ile bir test SMS iletisi gönderilmiş, IMAP kutusu bounce iletisini işlemiştir.',
            'Reverb çalışmaktadır; panelde bir bildirim anında düşer. Meilisearch indeksleri kurulmuş ve arama sonuç döndürmektedir.',
            'Bir fatura PDF dosyası Chromium ile üretilebilir.',
            'Supervisor işçileri ve cron çalışır; Sistem Sağlığı sayfası yeşildir.',
            'Gece yedeği alınmış ve geri yükleme doğrulaması başarıyla geçmiştir; şifreleme anahtarı ayrıca saklanmıştır.',
            'Lisans imza anahtarları kalıcı dizinde kuruludur (licensing:keys:check).',
            'Güvenlik günlüğünde yeni csp_violation kaydı yoktur; tüm herkese açık sayfalar tarayıcı konsolunda CSP hatasız açılır.',
            'security.txt etkin ve geçerlidir; robots.txt, site haritası ve manifest doğru alan adını gösterir.',
            'İlk yönetici hesabı oluşunca ADMIN_EMAIL satırı ile parola satırı (ADMIN_PASSWORD) .env dosyasından silinmiştir.',
            'Onay bandı yalnızca ziyaretçinin kararını kaydeder; şu anda hiçbir betik bu karara bağlı değildir. Siteye izleme betiği eklenirse onay denetimi o betikte kurulur.',
            'Koşul ve gizlilik sayfaları her dilde yayımdadır (ödeme onayı bunlara bağlanır) ve ödeme sayfasından sağlayıcıya yönlendirme tarayıcıda CSP hatasız çalışır.',
        ],
    ],
];
