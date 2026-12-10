# Site, Yönetim Paneli ve Lisans Sunucusu

Laravel 13 (PHP 8.5, Livewire 4, Filament 5, Tailwind 4, Alpine) tabanlı herkese açık site, yönetim paneli ve
lisans sunucusu. ERP/CRM ürününden bağımsızdır; onunla yalnızca HTTP sözleşmesi üzerinden konuşur.

Yönetim, plan ve spec dosyaları bu klasörde DEĞİL, ana dizindedir (`../`: `AGENTS.md`, `fenetrecomtr.md`,
`blueprints/`, `audit/`). Her kod oturumunda ana dizindeki `AGENTS.md` ve bu dosya ilk okunur. Marka ve alan adı
kodda yazılmaz; ayarlardan ve `.env` dosyasından gelir. Dağıtım planı: `../blueprints/website-deploy-ops.md`.

## Hızlı Başlangıç

1. `.env.example` dosyasını `.env` olarak kopyalayın ve veritabanı bilgilerinizi girin (ayrı veritabanı ve kullanıcı). Sırlar yalnızca `.env` dosyasında durur. Test veritabanını ayrı açıp adını `DB_TEST_DATABASE` ile verin (`_testing` ile bitmelidir).
2. `composer setup` bağımlılıkları kurar, `.env` yoksa şablondan oluşturur, anahtarı üretir ve veritabanını hazırlar (migration, `.env` içindeki veritabanı bilgilerine ihtiyaç duyar).
3. `composer dev` geliştirme süreçlerini birlikte başlatır: web sunucusu, Vite, ana/izleme/uzun iş kuyruğu işçileri ve zamanlayıcı (`schedule:work`); Reverb de kuruluysa onunla gelir. Tek tek: `php artisan serve --port=1113`, `npm run dev`.
4. Sistem verisi (sistem sayfaları, menü, vergi oranı, destek varsayılanları, bildirim kuralları) için `php artisan db:seed` çalıştırın.

### Sabit portlar

Uygulama 1113, Vite 5183, Reverb 8113, Meilisearch 7713 (`config/ops.php`); ERP ürününün portlarıyla çakışmaz.

## Komutlar

| Komut | İş |
|---|---|
| `composer test` / `composer hygiene` / `composer lint` / `composer analyse` | Test takımı / hijyen testleri / Pint / Larastan |
| `php artisan lang:check` | Beş dilin (tr, en, de, fr, nl) çeviri bütünlüğü |
| `php artisan project:hygiene [--package=PAKET]` | Dağınık `.md`, yönetim dizini, `.gitignore`/`export-ignore` sözleşmesi, sırlı `.env.example`; paket modunda yasak/zorunlu yollar |
| `php artisan ops:package [--staging]` | Dağıtım paketi (`dist/*.tar.gz` + `.sha256`); `--staging` temiz kopyada `--no-dev` kurar ve derler |
| `php artisan ops:env:check --env-file=... --root=... [--release-dir=...] [--extensions]` | Üretim `.env` doğrulaması (değerler yazdırılmaz) |
| `php artisan ops:health [--fail-on=...] [--signed-url=DAKIKA]` | Sağlık denetimleri; imzalı ayrıntılı sağlık bağlantısı |
| `php artisan ops:backup [--type=database\|files\|full]` | Yedek (sağlama toplamı + manifest + isteğe bağlı şifreleme) |
| `php artisan ops:backup:verify [ID]` / `ops:backup:prune` | Geri yükleme doğrulaması / saklama politikası temizliği |
| `php artisan ops:restore [ID] [--database=...]` | Yedeği doğrulama veritabanına yükler; canlıya yazmak `--overwrite-live` ve üretimde `--force` ister |
| `php artisan ops:deploy:status` / `ops:deploy:rollback` | Sürüm durumu / önceki sürüme dönüş (veritabanı geri alınmaz) |
| `php artisan ops:guide [--locale=tr] [--output=DOSYA]` | Operatör kurulum rehberi: ortam anahtarları, sağlayıcı adresleri, doğrulama komutları, yedek, anahtar yönetimi, yayın öncesi kontrol listesi (panelde Sistem altında "Kurulum Rehberi") |
| `php artisan ops:security-txt:enable [--dry-run]` | security.txt iletişimini destek e-postasından doldurur, bitiş tarihini ayarlar ve dosyayı yayına açar (var olan değerleri ezmez) |
| `php artisan billing:check-config` | Ödeme yayın hazırlığı: sağlayıcı anahtarları, canlı/test kipi uyumu, beş dilde koşul ve gizlilik sayfası, yönlendirme kökeni (değer yazdırmaz) |
| `php artisan ops:errors:build` | Nginx'in sunduğu statik hata sayfasını (5 dil) üretir |
| `php artisan panel:path [--set=ADRES\|--reset\|--sync\|--raw]` | Yönetim paneli adresi (varsayılan `admin`; panelde Genel Ayarlar'dan yalnız Sahip değiştirir). `--reset` unutulan adres için kurtarma yoludur, `--sync` veritabanı elle/yedekten değiştiyse kullanılır. Değişiklikten sonra `route:cache` ve Nginx giriş sınırı satırı güncellenir |

## Tasarım Sistemi Kuralı

Geliştirirken %100 design system kullanılır, istisna yok. Görünümler yalnız `x-ui.*` bileşenleri ve DS yerleşim sınıflarıyla (`ui-stack`, `ui-split`, `ui-form-grid` ...) yazılır; ham `<button>`, `<input>`, `<table>`, `<img>`, `<a>`, `<form>`, `style=`, `<style>`, ham renk ve yardımcı sınıf (Tailwind) yasaktır; formlar `x-ui.form`, görseller `x-ui.image` ile yazılır. Sayfa CSS'i (`resources/css/entries/`) yalnız yerleşim yazar. Karşılığı olmayan kalıp önce DS'ye eklenir (`/_design` kataloğunda örnek + beş dil + sözleşme). Bağımsız yüzeyler (e-posta: `MailPalette`, hata/kilit/tercih sayfaları: `x-sys.*` + `public/errors/errors.css`, PDF belge) renk ve ölçüyü token'dan derler. Kural `tests/Architecture/DesignSystemAdoptionTest.php`, `DesignSystemRulesTest.php` ve `e2e/specs/44-ds-adoption.spec.js` ile zorlanır; geliştirmede `<x-ui.button varient="...">` gibi yazım hataları hata verir (üretimde güvenli varsayılan).

## Klasör Haritası

`app/` kod, `config/` yapılandırma (`config/ops.php` operasyon ayarları), `database/` migration ve `SystemDataSeeder`, `deploy/` sunucu
şablonları ve betikleri (pakete girmez), `lang/` beş dil, `routes/` konu bazlı rotalar, `tests/` Pest (`tests/Architecture` mekanik hijyen), `e2e/` Playwright (pakete girmez), `VERSION` sürümün tek kaynağı.

## Dağıtım

Canlıya geliştirme dosyaları gitmez: `*.md`, `.claude`, `AGENTS.md`, `CLAUDE.md`, `.mcp.json`, `boost.json`, `auth.json`, `tests/`, `e2e/`, `deploy/` ve geliştirme yapılandırmaları pakete girmez;
`.gitattributes` `export-ignore` listesi `config/ops.php` ile birebir aynıdır ve `composer hygiene` bunu denetler.

### Canlı yayın (cPanel, SSH yok)

Canlı site paylaşımlı cPanel hosting üzerindedir. `main` çalışma dalıdır; canlıya giden `deploy` dalı = main + üretim `vendor/` + yüklenmiş görseller (cPanel'de yalnız `deploy` seçili kalır).
Akış: `main`e commit (arayüz değiştiyse önce `npm run build`) → `deploy/scripts/publish-deploy-branch.sh` → cPanel'de Update from Remote. `deploy` dalına force-push yapılmaz.
Sunucuda yerel kalanlar: `.env`, kök `.htaccess` cPanel blokları, canlıda yüklenen görseller, sayfa önbelleği. Canlıda `migrate` çalıştırılamaz; şema/ayar değişikliği SQL ya da panel adımıdır.

### Paket üretimi (VPS/Nginx kurulumu için alternatif)

`php artisan ops:package --staging` projeyi geçici bir kopyaya alır, `composer install --no-dev` ve `npm ci && npm run build`
çalıştırır, paketi ve SHA-256 özetini `dist/` altına yazar. Geliştirme bağımlılığı (Pest, Boost, PHPUnit ...) taşıyan bir
ağaçtan doğrudan paket üretimi reddedilir. Çıktı: `dist/release-YYYYMMDDHHMMSS.tar.gz` ve `.sha256`.

### Sunucu önkoşulları

- Nginx + PHP-FPM 8.5 (şablonlar: `deploy/nginx`, `deploy/php`), Supervisor (`deploy/supervisor`), cron (`deploy/cron`), MySQL 8, Meilisearch, HTTPS.
- Node.js ve Chromium (Browsershot ile PDF üretimi) sunucuda kurulu olmalıdır; PDF ve yedek işleri komut satırı işçisinde çalışır.
- FPM havuzunda `proc_open`, `popen`, `exec` kapalıdır; süreç çalıştıran işler (yedek, doğrulama, PDF) kuyruk işçisinde (CLI) çalışır, sonuç bildirim olarak gelir.
- Kuyruk: `--timeout=60`, `DB_QUEUE_RETRY_AFTER=90` (en az 30 sn fazla); uzun işler `ops_long` bağlantısında (`retry_after` 7200).

### İlk kurulum sırası

Anahtar listesi, sağlayıcı geri çağrı adresleri ve kontrol listesi için `php artisan ops:guide` çıktısına (ya da panelde Sistem altındaki Kurulum Rehberi sayfasına) bakın.

1. Dizinler: `{ROOT}/releases`, `{ROOT}/shared/{storage}`; `deploy/scripts/deploy.env.example` dosyasını `deploy.env` olarak doldurun.
2. `deploy/env.production.example` dosyasını `{ROOT}/shared/.env` olarak oluşturun (izin 0640) ve doldurun; sır değerleri yalnız burada durur.
3. Lisans imza anahtar dizini: `deploy/scripts/keys-setup.sh {KEYS_DIR}` (0700, sürüm dizinlerinin dışında).
4. Yedek şifreleme anahtarı: `php -r "echo 'base64:'.base64_encode(random_bytes(32));"` çıktısını `BACKUP_ENCRYPTION_KEY` yapın ve kopyasını çevrimdışı saklayın.
5. Nginx, FPM havuzu, Supervisor ve cron şablonlarını yerleştirin; sertifikayı bağlayın.
6. Paketi üretin ve kopyalayın: `deploy/scripts/deploy.sh dist/release-....tar.gz --first` (sistem verisini ve ilk yöneticiyi tohumlar; duman testi başarısızsa `current` bağı bırakılmaz).
7. `.env` içinden `ADMIN_PASSWORD` satırını silin; `ops:backup --type=full` ile ilk yedeği alın; `schedule:run` cron ve `ops` kuyruk işçisini doğrulayıp `ops:health` çalıştırın (hiçbir denetim kritik olmamalı).

### Sonraki dağıtımlar ve geri alma

`deploy.sh PAKET.tar.gz`: kilit, özet, disk, açma, bağlar, ortam denetimi, ÖNCEKİ sürümün koduyla yedek, (yıkıcı migration varsa bakım
modu), migration, önbellekler, atomik `current` geçişi, hizmet kancaları, duman testi (başarısızsa önceki sürüme dönüş). Elle geri alma:
`deploy/scripts/rollback.sh [SURUM]`. Veritabanı otomatik geri alınmaz; şema geriye uyumlu ilerler (kolon ekleme önce, kaldırma iki sürüm sonra).
`sudo` yalnız `systemctl reload <fpm>` ve `supervisorctl restart <grup>:<grup>-reverb` için gerekir (`PRIVILEGE_CMD=sudo`); sudoers'ta yalnız bu ikisini parolasız izinleyin.

### Felaket kurtarma (özet)

| # | Durum | Adım |
|---|---|---|
| R1 | Kötü sürüm | `rollback.sh`; veritabanı sorunluysa R3 |
| R2 | `.env`/`APP_KEY` kaybı | Çevrimdışı kasadaki kopyadan geri koyun; `APP_KEY` olmadan şifreli sütunlar okunamaz |
| R3 | Veritabanı bozulması | `ops:backup:verify`, ardından `ops:restore ID --database=<geçici>`; kontrol sonrası bakım modunda `--overwrite-live --force` (canlıya yazmak üç ayrı onay ister) |
| R4 | Yedek şifre anahtarı kaybı | Şifreli yedekler açılamaz; anahtarı çevrimdışı kasada tutun |
| R5 | İmza anahtarı kaybı | Anahtar dizini yedeği olmadan müşteri imzaları geçersizleşir; `keys-setup.sh` notlarındaki yedeği uygulayın |
| R6 | Disk dolu | `ops:backup:prune`, eski sürümler (`releases/`), günlükler; sağlık sayfası disk denetimi |
| R7 | Kuyruk birikti | Supervisor işçilerini ve `failed_jobs` tablosunu denetleyin; `php artisan queue:restart` |
| R8 | Zamanlayıcı durdu | cron kaydını ve `ops:health` zamanlayıcı denetimini kontrol edin |
| R9 | Hata oranı arttı | Sağlık sayfasındaki hata oranı denetimi, `storage/logs`, son sürüm; gerekirse R1 |
| R10 | Sır sızıntısı | İlgili anahtarı döndürün (APP_KEY için `APP_PREVIOUS_KEYS`), oturumları sonlandırın, `security` günlüğünü inceleyin |

### İçerik Güvenliği Politikası (CSP)

İhlaller `POST /csp-report` ucuna gelir ve `security` günlüğüne yazılır. Geçiş: önce `CSP_PUBLIC_MODE=report-only` ile günlüğü izleyin,
ödeme sağlayıcısı ve Turnstile kökenlerini `CSP_EXTRA_*` değişkenleriyle ekleyin (`deploy/env.production.example`), ihlal kalmayınca `enforce`'a alın.
Panel politikası Livewire/Alpine nedeniyle `unsafe-inline` ve `unsafe-eval` içerir; sıkılaştırma Livewire'ın CSP uyumlu derlemesine bağlıdır.

## Güvenlik

- `.env`, `auth.json` ve imza anahtarları sürüm denetimine ve pakete asla girmez; `.env.example` sırsızdır.
- Testler yalnızca `_testing` ile biten veritabanında çalışır; başka bir veritabanında başlamaz.
- Her yanıta güvenlik başlıkları ve `X-Request-Id` eklenir; günlüklerde parola, belirteç, bağlantı dizgisi ve lisans anahtarı maskelenir; günlük dosyaları 0640'tır.
- Yedekler üretimde şifrelidir ve uygulama dizininin dışında (`BACKUP_DIRECTORY`, 0700) durur; yedek ve doğrulama eylemleri parola doğrulamalı ve hız sınırlıdır.
- Bilinen kalan risk: sürüm paketleri lisans yanıtlarıyla aynı anahtarla imzalanır; panel ele geçirilirse imzalı zararlı sürüm üretilebilir (çevrimdışı sürüm anahtarı ve iki kişi onayı planlıdır).
