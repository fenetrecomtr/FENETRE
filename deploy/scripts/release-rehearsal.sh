#!/usr/bin/env bash
# =============================================================================
# Yayın provası: temiz kopyadan kurulum, migration bütünlüğü, paket temizliği, dağıtım ve kabul duman testi.
#
# Kullanım:
#   REHEARSAL_DB=<ad>_testing_<ek> deploy/scripts/release-rehearsal.sh
#
# Her şey geçici bir dizinde ve geçici bir veritabanında çalışır; canlı sunucuya, geliştirme veritabanına ve
# ana uygulama portuna dokunulmaz. Prova `.env` dosyası rastgele üretilmiş yer tutucularla kurulur; gerçek veritabanı
# bilgileri süreç ortamından gelir ve (ortam `.env` yer tutucusunu ezdiği için) dağıtımın `config:cache` çıktısına
# düz metin yazılır. Bu yüzden tüm geçici dizin sonunda silinir; `REHEARSAL_KEEP=1` ile korunan dizinde bile
# yapılandırma önbellekleri silinir.
#
# Ortam değişkenleri:
#   REHEARSAL_DB            Zorunlu. Boş test veritabanı; adı `_testing` / `_testing_<ek>` ile bitmeli ve geliştirme
#                           veritabanından farklı olmalı. Bitişte tabloları silinir (veritabanının kendisi kalır).
#   DB_HOST DB_PORT DB_USERNAME DB_PASSWORD
#                           Verilmezse kaynak projenin `.env` dosyasından okunur (değerler hiçbir yere yazdırılmaz).
#   REHEARSAL_SOURCE        Kaynak proje dizini (varsayılan: bu betiğin üst dizinlerindeki proje kökü).
#   REHEARSAL_PORT          Prova sunucusu portu (varsayılan: ops.ports.e2e_app, 1116). Ana uygulama portu kullanılamaz.
#   REHEARSAL_PACKAGE_TIMEOUT  `ops:package` için saniye sınırı; aşılırsa sistem `tar` ile yedek paketleme (varsayılan 120).
#   REHEARSAL_DB_PREFIX     İsteğe bağlı tablo öneki (varsayılan boş = öneksiz kurulum). Verilince kurulum, tohumlama,
#                           dağıtım ve duman testi aynı önekle koşar (`DB_PREFIX`); önek modu böylece sürüm öncesi sınanır.
#   REHEARSAL_KEEP=1        Geçici dizini ve tabloları silmez (hata ayıklama).
#   COMPOSER_AUTH           Özel paket deposu kimliği; verilmezse kaynaktaki `auth.json` okunur (kopyalanmaz).
#
# Çıkış kodu: 0 = hiç FAIL yok; 1 = en az bir FAIL. WARN, giderilmesi gereken ama dağıtımı durdurmayan bulgudur.
# =============================================================================
set -uo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SOURCE="${REHEARSAL_SOURCE:-$(cd "$SCRIPT_DIR/../.." && pwd)}"
PACKAGE_TIMEOUT="${REHEARSAL_PACKAGE_TIMEOUT:-120}"
RELEASE_VERSION="$(tr -d '[:space:]' < "$SOURCE/VERSION")"

# Başarısız/boş sonuç, türetilen yolları kök dizine düşürürdü (`/app`, `/root`): önce doğrulanır.
WORK="$(mktemp -d "${TMPDIR:-/tmp}/release-rehearsal.XXXXXX")" || { printf '%s\n' "Geçici dizin oluşturulamadı."; exit 2; }
[ -n "$WORK" ] && [ -d "$WORK" ] || { printf '%s\n' "Geçici dizin oluşturulamadı."; exit 2; }
APP="$WORK/app"          # temiz kopya (kurulum burada yapılır)
LOGS="$WORK/logs"
ROOT="$WORK/root"        # dağıtım kökü: releases/, shared/, current
mkdir -p "$LOGS"

RESULTS=()               # "DURUM|ad|ayrıntı|saniye"
SERVER_PID=""
DB_READY=0

# ---------------------------------------------------------------- yardımcılar

say() { printf '%s\n' "$*"; }

# Sonuç kaydeder ve satırı yazar. Kullanım: record DURUM ad "ayrıntı" [saniye]
record() {
    RESULTS+=("$1|$2|$3|${4:-0}")
    printf '[%-4s] %-28s %s\n' "$1" "$2" "$3"
}

# Komutu çalıştırır; çıktısı günlük dosyasına gider. Kullanım: run_stage ad "ayrıntı" komut...
# Başarılıysa PASS, başarısızsa FAIL kaydeder (son günlük satırları ayrıntıya eklenir).
run_stage() {
    local name="$1" detail="$2" start status=0; shift 2
    start=$SECONDS
    "$@" >"$LOGS/$name.log" 2>&1 || status=$?
    if [ "$status" -eq 0 ]; then
        record PASS "$name" "$detail" $((SECONDS - start))
    else
        record FAIL "$name" "$detail (çıkış $status; günlük: $(tail -n 3 "$LOGS/$name.log" | tr '\n' ' ' | cut -c1-300))" $((SECONDS - start))
    fi
    return "$status"
}

# Koşulu sınar. Kullanım: check DURUM_BAŞARISIZSA ad "başarı mesajı" "başarısızlık mesajı" komut...
check() {
    local failure_level="$1" name="$2" ok="$3" bad="$4"; shift 4
    if "$@" >/dev/null 2>&1; then record PASS "$name" "$ok"; else record "$failure_level" "$name" "$bad"; fi
}

artisan_app() { ( cd "$APP" && php artisan "$@" ); }

# Süre sınırlı çalıştırma (macOS'ta `timeout` yoktur).
with_timeout() { local seconds="$1"; shift; perl -e 'alarm shift; exec @ARGV' "$seconds" "$@"; }

cleanup() {
    [ -n "$SERVER_PID" ] && kill "$SERVER_PID" 2>/dev/null
    if [ "${REHEARSAL_KEEP:-0}" = "1" ]; then
        # Yapılandırma önbelleği gerçek veritabanı parolasını düz metin taşır; korunan dizinde bırakılmaz.
        rm -f "$APP/bootstrap/cache/config.php" "$ROOT"/releases/*/bootstrap/cache/config.php
        say "Geçici dizin korundu: $WORK (yapılandırma önbellekleri silindi)"
        return
    fi
    if [ "$DB_READY" = "1" ] && [ -f "$APP/vendor/autoload.php" ]; then ( cd "$APP" && php artisan db:wipe --force >/dev/null 2>&1 ) || true; fi
    rm -rf "$WORK"
}
trap cleanup EXIT

# ---------------------------------------------------------------- ön koşullar

[ -n "${REHEARSAL_DB:-}" ] || { say "REHEARSAL_DB zorunlu (boş bir *_testing_<ek> veritabanı)."; exit 2; }
printf '%s' "$REHEARSAL_DB" | grep -Eq '_testing(_[a-z0-9]+)?$' || { say "REHEARSAL_DB adı _testing veya _testing_<ek> ile bitmeli."; exit 2; }
for tool in git composer npm php curl openssl tar perl; do command -v "$tool" >/dev/null || { say "Gerekli araç yok: $tool"; exit 2; }; done

# `.env` değerini yazdırmadan okur.
source_env() { sed -n "s/^$1=//p" "$SOURCE/.env" 2>/dev/null | head -n1 | tr -d '"'; }

[ "$REHEARSAL_DB" != "$(source_env DB_DATABASE)" ] || { say "REHEARSAL_DB geliştirme veritabanıyla aynı olamaz."; exit 2; }
# Prova `migrate:fresh` ve `db:wipe` çalıştırır: test paketinin (Pest) veritabanı da korunur.
[ "$REHEARSAL_DB" != "$(source_env DB_TEST_DATABASE)" ] || { say "REHEARSAL_DB test paketinin veritabanıyla (DB_TEST_DATABASE) aynı olamaz."; exit 2; }

export DB_CONNECTION=mysql
export DB_HOST="${DB_HOST:-$(source_env DB_HOST)}" DB_PORT="${DB_PORT:-$(source_env DB_PORT)}"
export DB_USERNAME="${DB_USERNAME:-$(source_env DB_USERNAME)}" DB_PASSWORD="${DB_PASSWORD:-$(source_env DB_PASSWORD)}"
export DB_DATABASE="$REHEARSAL_DB"
printf '%s' "${REHEARSAL_DB_PREFIX:-}" | grep -Eq '^[A-Za-z0-9_]*$' || { say "REHEARSAL_DB_PREFIX yalnız harf, rakam ve alt çizgi içerebilir."; exit 2; }
export DB_PREFIX="${REHEARSAL_DB_PREFIX:-}"
export ADMIN_EMAIL="rehearsal@example.invalid" ADMIN_PASSWORD="$(openssl rand -hex 16)" ADMIN_NAME="Rehearsal"
# Özel depo kimliği dışa aktarılmaz; yalnız `composer install` aşamasına verilir.
if [ -z "${COMPOSER_AUTH:-}" ] && [ -f "$SOURCE/auth.json" ]; then COMPOSER_AUTH="$(cat "$SOURCE/auth.json")"; fi

say "Yayın provası: sürüm $RELEASE_VERSION, geçici dizin $WORK"

# ---------------------------------------------------------------- 1) temiz kopya

# Kaynak ağacı (bağımlılıklar, sırlar ve derleme çıktıları hariç) geçici bir depoya işlenir ve oradan klonlanır:
# `.gitignore` kuralları gerçek bir klonla aynı sonucu verir.
stage_clone() {
    local seed="$WORK/seed"
    mkdir "$seed"
    rsync -a --exclude=/vendor --exclude=/node_modules --exclude=/.env --exclude=/auth.json --exclude=/dist --exclude=/.git "$SOURCE/" "$seed/"
    ( cd "$seed" && git init -q -b main && git add -A && git -c user.name=rehearsal -c user.email=rehearsal@invalid commit -qm seed )
    git clone -q "file://$seed" "$APP" && rm -rf "$seed"
}
run_stage clone "temiz klon (git ls-files ile)" stage_clone || exit 1

# ---------------------------------------------------------------- 2) bağımlılıklar ve derleme

run_stage composer "composer install --no-dev" env COMPOSER_AUTH="${COMPOSER_AUTH:-}" bash -c "cd '$APP' && cp .env.example .env && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader" || exit 1
run_stage frontend "npm ci + vite build" env -u DB_PASSWORD -u ADMIN_PASSWORD -u COMPOSER_AUTH bash -c "cd '$APP' && npm ci --no-audit --no-fund && npm run build" || exit 1
check FAIL build_manifest "public/build/manifest.json var" "derleme manifesti yok" test -f "$APP/public/build/manifest.json"

# ---------------------------------------------------------------- 3) kurulum: .env, anahtar, sıfırdan migration

run_stage app_key "APP_KEY üretimi" artisan_app key:generate --force --no-interaction
DB_READY=1
# Tohumsuz kurulum: gerçek ilk dağıtım yalnız `deploy.sh --first` ile sistem verisini ve yönetici hesabını tohumlar;
# veritabanı provada da aynı yoldan dolar (bkz. deploy_first ve site_content aşamaları).
run_stage migrate_fresh "migrate:fresh (boş veritabanı, tohumsuz)" artisan_app migrate:fresh --force --no-interaction || exit 1

pending="$(artisan_app migrate:status 2>/dev/null | grep -c 'Pending' || true)"
[ "$pending" = "0" ] && record PASS migrate_status "bekleyen migration yok" || record FAIL migrate_status "$pending bekleyen migration"

# Migration sırası: bir tablo yalnız zaten var olan tabloya bağlanır. `migrate:fresh` başarısı bunu kanıtlar;
# ek olarak lisans tablolarının destek/faturalama dış anahtarlarından önce oluştuğu dosya sırasıyla doğrulanır.
order_ok() {
    local files license support billing
    files="$(ls "$APP/database/migrations")"
    license="$(printf '%s\n' "$files" | grep -n 'create_licenses_table' | cut -d: -f1)"
    support="$(printf '%s\n' "$files" | grep -n 'add_license_to_support_tickets' | cut -d: -f1)"
    billing="$(printf '%s\n' "$files" | grep -n 'add_billing_links_to_license_tables' | cut -d: -f1)"
    [ -n "$license" ] && [ "$license" -lt "${support:-0}" ] && [ "$license" -lt "${billing:-0}" ]
}
check FAIL migration_order "lisans tabloları destek/faturalama bağlarından önce" "migration sırası bozuk" order_ok

# Son grup geri alma: sıradaki 3 migration geri alınır ve yeniden uygulanır.
rollback_last() { artisan_app migrate:rollback --step=3 --force --no-interaction && artisan_app migrate --force --no-interaction; }
run_stage rollback_last "son 3 migration geri al + yeniden uygula" rollback_last

# Tam derinlik geri alma bilgi amaçlıdır (üretimde geri alma kullanılmaz); sonuç WARN olarak raporlanır.
rollback_all() { artisan_app migrate:reset --force --no-interaction; }
if rollback_all >"$LOGS/rollback_full.log" 2>&1; then
    record PASS rollback_full "tüm migration'lar geri alınır"
else
    record WARN rollback_full "tam geri alma başarısız: $(grep -m1 -E 'SQLSTATE|FAIL' "$LOGS/rollback_full.log" | cut -c1-160)"
fi
# Kurulu sistemde migration'lar tek grupta değildir: eski adlı dosyalar sonraki güncellemeyle, daha yeni bir grupta çalışmış
# olabilir. Paket tablolarını temizleyen eski adlı dosya son gruba alınır; tam geri alma ve yeniden kurulum yine geçmelidir.
installed_order() {
    artisan_app migrate:fresh --force --no-interaction \
        && artisan_app tinker --execute='Illuminate\Support\Facades\DB::table("migrations")->where("migration", "0001_01_01_000003_remove_published_tables_on_full_rollback")->update(["batch" => 2]);' \
        && artisan_app migrate:reset --force --no-interaction \
        && artisan_app migrate --force --no-interaction
}
run_stage installed_order "kurulu sıra: tam geri alma + yeniden kurulum" installed_order
run_stage migrate_again "migrate:fresh (geri alma sonrası temiz durum, tohumsuz)" artisan_app migrate:fresh --force --no-interaction || exit 1

# ---------------------------------------------------------------- 4) üretim ortamı denetimi

# Üretim benzeri ortam dosyası: rastgele yer tutucular; anahtar dizini kök dışında ve 0700.
mkdir -p "$ROOT/shared" "$WORK/keys" && chmod 700 "$WORK/keys"
PROD_ENV="$ROOT/shared/.env"
# `config:show` değerin yanında anahtar adını da yazar (`ops.ports.e2e_app ... 1116`): yalnız son alan alınır.
PORT="${REHEARSAL_PORT:-$(artisan_app config:show ops.ports.e2e_app 2>/dev/null | awk '{print $NF}' | tr -dc '0-9')}"
APP_PORT="$(artisan_app config:show ops.ports.app 2>/dev/null | awk '{print $NF}' | tr -dc '0-9')"
write_prod_env() {
    sed -e "s#{{DOMAIN}}#rehearsal.example.invalid#g" -e "s#{{KEYS_DIR}}#$WORK/keys#g" "$APP/deploy/env.production.example" > "$PROD_ENV"
    {
        # Veritabanına şifreli yazılan değerler (tohumlama) çalışma zamanında okunabilsin diye kurulumdaki anahtar kullanılır.
        grep -m1 '^APP_KEY=' "$APP/.env"
        printf 'DB_DATABASE=%s\nDB_USERNAME=placeholder\nDB_PASSWORD=placeholder\nDB_PREFIX=%s\n' "$REHEARSAL_DB" "${REHEARSAL_DB_PREFIX:-}"
        printf 'BACKUP_ENCRYPTION_KEY=base64:%s\nSESSION_ENCRYPT=true\nBACKUP_DIRECTORY=%s\n' "$(openssl rand -base64 32)" "$WORK/backups"
        printf 'TRUSTED_PROXIES=127.0.0.1\n'
        printf 'BROADCAST_CONNECTION=log\nPANEL_REALTIME_ENABLED=false\nSCOUT_DRIVER=database\n'
        printf 'MAIL_MAILER=smtp\nMAIL_HOST=127.0.0.1\nMAIL_PORT=2525\nMAIL_FROM_ADDRESS=noreply@rehearsal.example.invalid\nSMS_DRIVER=fake\n'
    } >> "$PROD_ENV"
    chmod 640 "$PROD_ENV"
}
write_prod_env
# Aynı anahtar iki kez geçerse son değer kazanır; tekilleştirme için sondan okunur.
awk -F= '!/^#/ && NF {v[$1]=$0} END {for (k in v) print v[k]}' "$PROD_ENV" | sort > "$PROD_ENV.tmp" && mv "$PROD_ENV.tmp" "$PROD_ENV" && chmod 640 "$PROD_ENV"
printf 'placeholder\n' > "$WORK/keys/passphrase" && chmod 600 "$WORK/keys/passphrase"
export ENV_CHECK_ARGS="--allow-test-database"
run_stage env_check "ops:env:check (üretim ortamı)" artisan_app ops:env:check --env-file="$PROD_ENV" --root="$ROOT" --allow-test-database
check FAIL env_example_secrets ".env.example sır içermiyor" ".env.example dolu sır değeri taşıyor" \
    bash -c "! grep -E '^[A-Z0-9_]*(KEY|SECRET|TOKEN|PASSWORD|PASSPHRASE)[A-Z0-9_]*=.+' '$APP/.env.example' | grep -vE '^(MAIL_PASSWORD[=]null|VITE_[A-Z0-9_]+=|[A-Z0-9_]*_SITE_KEY=|[A-Z0-9_]*_(DIRECTORY|FILE)=)'"

# ---------------------------------------------------------------- 5) paket

DIST="$WORK/dist"
PACKAGE=""
stage_package() {
    local start=$SECONDS
    if with_timeout "$PACKAGE_TIMEOUT" php "$APP/artisan" ops:package --source="$APP" --output="$DIST" --release-version="$RELEASE_VERSION" >"$LOGS/package.log" 2>&1; then
        PACKAGE="$(ls "$DIST"/*.tar.gz 2>/dev/null | head -n1)"
        record PASS package "ops:package ile üretildi ($((SECONDS - start)) sn)"
        return
    fi
    # Yedek yol: aynı dosya seçimi (`--dry-run --list`) sistem `tar` ile arşivlenir. Asıl komutun başarısızlığı WARN'dır.
    record WARN package_primary "ops:package $PACKAGE_TIMEOUT sn içinde bitmedi/başarısız (PharData::addFile karesel yavaşlar)"
    rm -rf "$DIST"; mkdir -p "$DIST"
    ( cd "$APP" && php artisan ops:package --dry-run --list --source="$APP" 2>/dev/null | grep -Ev '^\s*$|^\s+INFO' ) > "$WORK/package.list"
    local stamp manifest_dir="$WORK/manifest"
    stamp="$(date +%Y%m%d%H%M%S)"; mkdir -p "$manifest_dir"
    printf '{"version": "%s", "git_sha": null, "file_count": %s}\n' "$RELEASE_VERSION" "$(wc -l < "$WORK/package.list" | tr -d ' ')" > "$manifest_dir/.release-manifest.json"
    ( cd "$APP" && tar -cf "$DIST/release-$stamp.tar" -T "$WORK/package.list" ) && tar -rf "$DIST/release-$stamp.tar" -C "$manifest_dir" .release-manifest.json \
        && gzip -f "$DIST/release-$stamp.tar" && ( cd "$DIST" && shasum -a 256 "release-$stamp.tar.gz" > "release-$stamp.tar.gz.sha256" )
    PACKAGE="$DIST/release-$stamp.tar.gz"
    [ -f "$PACKAGE" ]
}
run_stage package_build "dağıtım paketi (.tar.gz + SHA-256)" stage_package || exit 1

# Paket içeriği: yalnız bilinen üst düzey girdiler bulunabilir; yasak adlar hiçbir derinlikte bulunamaz.
tar -tzf "$PACKAGE" | sed 's#^\./##' > "$WORK/package.contents"
ALLOWED_TOP='^(app|bootstrap|config|database|lang|public|resources|routes|storage|vendor|artisan|composer\.json|composer\.lock|\.env\.example|\.htaccess|VERSION|\.release-manifest\.json)(/|$)'
unexpected="$(grep -Ev "$ALLOWED_TOP" "$WORK/package.contents" | grep -Ev '^$' | cut -d/ -f1 | sort -u | tr '\n' ' ')"
[ -z "$unexpected" ] && record PASS package_toplevel "yalnız izinli üst düzey girdiler" || record FAIL package_toplevel "pakette beklenmeyen girdiler: $unexpected"

forbidden="$(grep -Ei '(^|/)(\.DS_Store|auth\.json|AGENTS\.md|CLAUDE\.md|phpunit\.xml|\.mcp\.json|boost\.json)$|\.md$|\.pem$|\.key$|\.sql(\.gz)?$|(^|/)\.env($|\.[a-z]+$)' "$WORK/package.contents" | grep -Ev '^\.env\.example$' | head -n 5 | tr '\n' ' ')"
[ -z "$forbidden" ] && record PASS package_forbidden "yasak dosya yok (md, sır, IDE, AI yapılandırması)" || record FAIL package_forbidden "yasak dosyalar: $forbidden"
check FAIL package_vendor_prod "vendor üretim bağımlılıkları (dev paketi yok)" "pakette dev bağımlılığı var" \
    bash -c "! grep -qE '^vendor/(pestphp|phpunit|larastan|laravel/(pint|boost|pail|sail))/' '$WORK/package.contents'"
check FAIL package_manifest "manifest + özet dosyası" "manifest/özet eksik" bash -c "grep -qx '.release-manifest.json' '$WORK/package.contents' && test -f '$PACKAGE.sha256'"

# ---------------------------------------------------------------- 6) dağıtım (sıfır kesinti betikleri, geçici kökte)

# Sürüm ortamı: dağıtım betiği `deploy.env` yerine ortam değişkeniyle yapılandırılır; sistem hizmetlerine dokunulmaz.
export DEPLOY_CONFIG=/nonexistent DEPLOY_ROOT="$ROOT" SKIP_HOOKS=1 MIN_FREE_GB=0 KEEP_RELEASES=2 SMOKE_CMD=true
deploy_first() { RELEASE_STAMP=20261201000000 bash "$APP/deploy/scripts/deploy.sh" "$PACKAGE" --first --skip-backup; }
run_stage deploy_first "deploy.sh --first (geçici kök)" deploy_first || exit 1
check FAIL deploy_current "current -> release-20261201000000" "current bağı yanlış" \
    bash -c "[ \"\$(basename \"\$(readlink '$ROOT/current')\")\" = release-20261201000000 ]"
check FAIL deploy_release_clean "sürümde AGENTS/tests yok, .env ve storage bağlı" "sürüm dizini kirli" \
    bash -c "[ ! -e '$ROOT/releases/release-20261201000000/AGENTS.md' ] && [ ! -d '$ROOT/releases/release-20261201000000/tests' ] && [ -L '$ROOT/releases/release-20261201000000/.env' ] && [ -L '$ROOT/releases/release-20261201000000/storage' ]"

# ---------------------------------------------------------------- 7) kabul duman testi (yerel geçici örnek)

if [ -z "$PORT" ] || [ "$PORT" = "${APP_PORT:-0}" ]; then
    record FAIL port_guard "prova portu belirlenemedi veya ana uygulama portuyla aynı ($PORT)"; exit 1
fi
if lsof -nP -iTCP:"$PORT" -sTCP:LISTEN >/dev/null 2>&1; then
    record FAIL port_guard "prova portu $PORT kullanımda"; exit 1
fi

CURRENT_DIR="$(cd -P "$ROOT/current" && pwd)"
HOST_NAME="rehearsal.example.invalid"
BASE="https://$HOST_NAME"

# Prova sunucusu yerelde düz HTTP konuşur; üretimdeki Nginx gibi TLS'i sonlandırıp vekil başlıklarını ekleyen bir
# `curl` sarmalayıcısı alan adını yerel porta çevirir. Böylece APP_URL, güvenilir alan adı, güvenli çerez ve
# imzalı bağlantılar (imza alan adına bağlıdır) üretimdeki gibi sınanır.
REAL_CURL="$(command -v curl)"
mkdir -p "$WORK/bin"
cat > "$WORK/bin/curl" <<SHIM
#!/usr/bin/env bash
args=()
for argument in "\$@"; do args+=("\${argument//https:\/\/$HOST_NAME/http://127.0.0.1:$PORT}"); done
exec "$REAL_CURL" -H 'Host: $HOST_NAME' -H 'X-Forwarded-Proto: https' "\${args[@]}"
SHIM
chmod +x "$WORK/bin/curl"
export PATH="$WORK/bin:$PATH"

# Yerleşik sunucunun yönlendiricisi `index.php` dosyasını çalışma dizininde arar: dizin `public` olmalıdır.
# Üretimdeki php.ini gibi sürüm başlığı kapalıdır (deploy/php/php-production.ini.example). Ortam dosyası yer
# tutucu DB bilgisi taşır; gerçek bağlantı bilgisi yalnız süreç ortamından gelir.
( cd "$CURRENT_DIR/public" && exec php -d expose_php=0 -S "127.0.0.1:$PORT" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php >"$LOGS/server.log" 2>&1 ) &
SERVER_PID=$!; disown "$SERVER_PID"
for _ in $(seq 1 50); do curl -s -o /dev/null "$BASE/up" && break; sleep 0.2; done

http_code() { curl -s -o /dev/null -m 20 -w '%{http_code}' "$@"; }
expect_code() {
    local name="$1" want="$2"; shift 2
    local got; got="$(http_code "$@")"
    case "$got" in $want) record PASS "$name" "HTTP $got";; *) record FAIL "$name" "HTTP $got (beklenen $want)";; esac
}

# Gerçek ilk dağıtım yalnız sistem verisini ve yönetici hesabını tohumlar (deploy.sh --first); sistem sayfaları TASLAK
# olduğundan site kökü yayımlanana dek 404 verir (tasarım gereği). Operatörün kurulum sonrası içerik adımı
# (`db:seed --class=CmsSiteSeeder`: sayfalar, menüler, varsayılan yayımlı içerik) burada, gerçekte belgelendiği biçimde uygulanır.
check FAIL first_deploy_seeds "deploy.sh --first sistem verisini tohumluyor" "deploy.sh SystemDataSeeder'ı çağırmıyor" grep -q 'SystemDataSeeder' "$APP/deploy/scripts/deploy.sh"
site_content() { ( cd "$CURRENT_DIR" && php artisan db:seed --class='Database\Seeders\CmsSiteSeeder' --force --no-interaction ); }
run_stage site_content "site içeriği (CmsSiteSeeder, 5 dil yayımı)" site_content

# Derin sağlık ucu ilk dağıtımda üç şeyi KRİTİK sayar: zamanlayıcı hiç çalışmadı, henüz yedek yok, e-posta sürücüsü
# teslim etmiyor. Gerçek kurulumda bunlar cron kaydı, ilk yedek ve SMTP ayarıdır (deploy/cron, ops:backup); prova
# aynı operatör adımlarını uygular. Bu aynı zamanda zamanlayıcıyı ve yedek komutunu sınar.
# İmza anahtarı yoksa derin sağlık "lisans cevapları imzalanamaz" diye KRİTİK der; anahtar dizini yalnız ortamdaki yoldan okunur.
KEYDIR_ENV="LICENSE_SIGNING_KEYS_DIRECTORY=$WORK/keys"
license_keys() { ( cd "$CURRENT_DIR" && env "$KEYDIR_ENV" php artisan license:keys:generate --bits=2048 --no-interaction ); }
run_stage license_keys "imza anahtar çifti (license:keys:generate)" license_keys
operator_steps() {
    ( cd "$CURRENT_DIR" && php artisan schedule:run --no-interaction && php artisan ops:backup --type=database --trigger=manual --no-interaction && sleep 2 && php artisan ops:health --fail-on=never --no-interaction )
}
run_stage operator_steps "schedule:run + ilk yedek (ops:backup) + sağlık denetimi" operator_steps

export SMOKE_BASE_URL="$BASE"; unset SMOKE_CMD
real_smoke() { bash -c ". '$APP/deploy/scripts/common.sh'; load_config; smoke_test"; }
run_stage deploy_smoke "common.sh smoke_test (gerçek uçlar + derin sağlık)" real_smoke

expect_code up "200" "$BASE/up"
# Genel adresler öneksizdir: varsayılan dil kökte, diğer diller kendi ön ekinde yayımlanır.
expect_code site_home_default "200" "$BASE/"
expect_code health "200" "$BASE/health"
expect_code admin_login "200" "$BASE/admin/login"
# Herkese açık durum sayfası varsayılan KAPALIdır (404, varlığı sezdirilmez); ayardan açılınca 200 verir.
expect_code status_page_default_off "404" "$BASE/status"
enable_status() { ( cd "$CURRENT_DIR" && php artisan tinker --execute='$settings = app(App\Settings\MonitoringSettings::class); $settings->enabled = true; $settings->public_status_enabled = true; $settings->save();' ); }
run_stage status_enable "durum sayfası ayardan açıldı" enable_status
expect_code status_page "200" "$BASE/status"
expect_code status_feed "200" "$BASE/status/feed.rss"
expect_code robots "200" "$BASE/robots.txt"
expect_code manifest "200" "$BASE/manifest.webmanifest"
expect_code sitemap "200" "$BASE/sitemap.xml"
# Varsayılan dil kökte, diğer diller kendi önekinde yayımlanır; liste ve iletişim adresi uygulamadan okunur.
OTHER_LOCALES="$( ( cd "$CURRENT_DIR" && php artisan tinker --execute='echo implode(" ", array_diff(array_keys(config("locales.supported")), [config("locales.default")]));' ) 2>/dev/null | tail -n1)"
CONTACT_SLUG="$( ( cd "$CURRENT_DIR" && php artisan tinker --execute='echo __("site.system_slugs.contact", [], config("locales.default"));' ) 2>/dev/null | tail -n1)"
for locale in $OTHER_LOCALES; do
    expect_code "site_home_$locale" "200" "$BASE/$locale/"
done

# Hız ve erişilebilirlik kapısı (performans >= 90, erişilebilirlik >= 95, CLS <= 0,1). Tarayıcı kurulu değilse uyarı verir.
lighthouse_gate() { ( cd "$APP" && node deploy/scripts/lighthouse-gate.mjs --upstream="http://127.0.0.1:$PORT" --host="$HOST_NAME" / /${OTHER_LOCALES%% *}/ /$CONTACT_SLUG/ >"$LOGS/lighthouse.log" 2>&1 ); }
lighthouse_status=0; lighthouse_gate || lighthouse_status=$?
case "$lighthouse_status" in
    0) record PASS lighthouse "$(grep -c '^PASS' "$LOGS/lighthouse.log") sayfa eşikleri sağladı" ;;
    3) record WARN lighthouse "tarayıcı kurulu değil; ölçüm atlandı" ;;
    *) record FAIL lighthouse "eşik aşıldı: $(grep -A1 '^FAIL' "$LOGS/lighthouse.log" | tr '\n' ' ' | cut -c1-300)" ;;
esac
# İmzasız derin sağlık isteği uygulama tarafından bilerek 404 ile gizlenir; `/health` 200 olduğundan rota bozukluğu ayrıca yakalanır.
expect_code health_detailed_unsigned "404" "$BASE/health/detailed"

# Lisans ucu: test lisansıyla etkinleştirme + imzalı kontrol cevabı + hatalı anahtar reddi.
license_setup() {
    ( cd "$CURRENT_DIR" && env "$KEYDIR_ENV" php artisan tinker --execute='
        $customer = App\Models\Customer::query()->create(["type" => "organization", "name" => "Rehearsal", "locale" => "en", "status" => "active"]);
        $plan = App\Models\Plan::query()->firstOrCreate(["code" => "rehearsal"], ["name" => ["en" => "Rehearsal"]]);
        $license = app(App\Services\Licensing\LicenseIssuer::class)->issue($customer, $plan);
        file_put_contents(getenv("REHEARSAL_SECRET_DIR")."/license.key", $license->key);
        file_put_contents(getenv("REHEARSAL_SECRET_DIR")."/public.pem", App\Models\LicenseSigningKey::query()->firstOrFail()->public_key_pem);
    ' )
}
mkdir -p "$WORK/secret" && chmod 700 "$WORK/secret"
export REHEARSAL_SECRET_DIR="$WORK/secret"
run_stage license_seed "test lisansı (anahtar ve genel anahtar dışa aktarımı)" license_setup

if [ -s "$WORK/secret/license.key" ]; then
    LICENSE_KEY="$(cat "$WORK/secret/license.key")"
    license_call() {
        curl -s -m 20 -X POST "$BASE/license/$1" -H 'Content-Type: application/json' -H 'Accept: application/json' \
            -d "{\"key\":\"$2\",\"domain\":\"$HOST_NAME\"}"
    }
    verify_envelope() { php -r '
        $e = json_decode(stream_get_contents(STDIN), true);
        exit(is_string($e["payload"] ?? null) && openssl_verify($e["payload"], base64_decode((string) ($e["signature"] ?? ""), true) ?: "", file_get_contents($argv[1]), OPENSSL_ALGO_SHA256) === 1
            && ($p = json_decode($e["payload"], true)) && ($p["key_hash"] ?? null) === hash("sha256", $argv[2]) ? 0 : 1);
    ' "$WORK/secret/public.pem" "$LICENSE_KEY"; }
    license_call activate "$LICENSE_KEY" >/dev/null
    license_call check "$LICENSE_KEY" | verify_envelope && record PASS license_check "imzalı cevap doğrulandı (RSA-SHA256, key_hash)" || record FAIL license_check "imza/özet doğrulaması başarısız"
    # Geçersiz anahtar: ya 4xx ya da imzalı cevapta `invalid` durumu; asla `active` olamaz.
    unknown_key_is_rejected() {
        local code body
        code="$(http_code -X POST "$BASE/license/check" -H 'Content-Type: application/json' -H 'Accept: application/json' -d "{\"key\":\"INVALID-KEY\",\"domain\":\"$HOST_NAME\"}")"
        case "$code" in 4??) return 0;; 200) ;; *) return 1;; esac
        body="$(license_call check INVALID-KEY)"
        printf '%s' "$body" | php -r '$e = json_decode(stream_get_contents(STDIN), true); $p = json_decode((string) ($e["payload"] ?? ""), true); exit(is_array($p) && ($p["status"] ?? "active") !== "active" ? 0 : 1);'
    }
    check FAIL license_bad_key "geçersiz anahtar etkin sayılmadı" "geçersiz anahtar kabul edildi" unknown_key_is_rejected
else
    record FAIL license_check "lisans anahtarı üretilemedi"
fi

# Webhook imzası: imzasız/yanlış imzalı ödeme olayı kabul edilmez (2xx olamaz) ve sunucu hatası vermez.
for driver in stripe iyzico; do
    code="$(http_code -X POST "$BASE/hooks/payments/$driver" -H 'Content-Type: application/json' -H 'Stripe-Signature: t=1,v1=bad' -d '{"id":"evt_rehearsal"}')"
    # Yalnız imza/erişim reddi sayılır: 404/405 (uç yok, rota bozuk) reddedildi sayılmaz.
    case "$code" in 400|401|403) record PASS "webhook_$driver" "imzasız olay reddedildi (HTTP $code)";; *) record FAIL "webhook_$driver" "HTTP $code (beklenen 400/401/403)";; esac
done
code="$(http_code -X POST "$BASE/hooks/comms/sms/netgsm" -H 'Content-Type: application/json' -d '{}')"
case "$code" in 401|403) record PASS webhook_sms "imzasız SMS olayı reddedildi (HTTP $code)";; *) record FAIL webhook_sms "HTTP $code (beklenen 401/403)";; esac

# Güvenlik başlıkları ve sürüm sızıntısı.
headers="$(curl -sI -m 20 "$BASE/admin/login")"
printf '%s' "$headers" | grep -qi '^x-powered-by' && record FAIL header_leak "X-Powered-By sızıyor" || record PASS header_leak "sürüm sızdıran başlık yok"
printf '%s' "$headers" | grep -qi '^x-content-type-options: nosniff' && record PASS header_nosniff "X-Content-Type-Options: nosniff" || record FAIL header_nosniff "nosniff başlığı yok"

# ---------------------------------------------------------------- 8) ikinci dağıtım, geri alma, kayıt

second_deploy() { RELEASE_STAMP=20261202000000 SMOKE_CMD=true bash "$APP/deploy/scripts/deploy.sh" "$PACKAGE" --skip-backup; }
run_stage deploy_second "deploy.sh (ikinci sürüm)" second_deploy
check FAIL deploy_switch "current -> release-20261202000000" "geçiş başarısız" bash -c "[ \"\$(basename \"\$(readlink '$ROOT/current')\")\" = release-20261202000000 ]"
rollback_run() { SMOKE_CMD=true bash "$APP/deploy/scripts/rollback.sh"; }
run_stage rollback_script "rollback.sh" rollback_run
check FAIL rollback_current "current -> release-20261201000000" "geri alma sonrası bağ yanlış" bash -c "[ \"\$(basename \"\$(readlink '$ROOT/current')\")\" = release-20261201000000 ]"
deploy_status_run() { ( cd "$ROOT/current" && php artisan ops:deploy:status --root="$ROOT" ); }
run_stage deploy_status "ops:deploy:status" deploy_status_run
check FAIL deployments_table "dağıtım geçmişi: succeeded + rolled_back kayıtları" "dağıtım kaydı yazılmadı" \
    bash -c "grep -q succeeded '$LOGS/deploy_status.log' && grep -q rolled_back '$LOGS/deploy_status.log'"

# ---------------------------------------------------------------- 9) port ve servis matrisi

ports_ok() {
    local file="$1"; shift
    local port
    for port in "$@"; do grep -q "$port" "$file" || { say "$file: $port yok" >&2; return 1; }; done
}
check FAIL ports_config "config/ops.php: 1113/5183/8113/7713" "port yapılandırması eksik" ports_ok "$APP/config/ops.php" 1113 5183 8113 7713
check FAIL ports_env_example ".env.example: 1113/5183/8113/7713" ".env.example port eksik" ports_ok "$APP/.env.example" 1113 5183 8113 7713
check FAIL ports_deploy_templates "nginx/supervisor/ortam şablonu: 1113/8113/7713" "dağıtım şablonlarında port eksik" \
    bash -c "grep -rq 1113 '$APP/deploy/nginx' && grep -rq 8113 '$APP/deploy/nginx' '$APP/deploy/supervisor' && grep -q 7713 '$APP/deploy/env.production.example'"
# Yorum satırları (ör. "ERP'deki 8080 ile çakışmaz") dışındaki yapılandırma satırlarında yabancı port aranır.
foreign_ports_absent() {
    ! grep -rEh --exclude=release-rehearsal.sh -v '^\s*(#|//|\*|/\*)' "$APP/.env.example" "$APP/deploy" "$APP/vite.config.js" 2>/dev/null \
        | grep -E '(^|[^0-9])(1112|8080|7700)([^0-9]|$)'
}
check FAIL ports_foreign "başka ürün portları (1112, 8080, 7700) şablonlarda yok" "yabancı port kalıntısı" foreign_ports_absent
ports_listening() { lsof -nP -iTCP:"$PORT" -sTCP:LISTEN >/dev/null 2>&1; }
check FAIL ports_probe "prova sunucusu $PORT portunda dinliyor (ana uygulama ve yardımcı portlara dokunulmadı)" "prova sunucusu dinlemiyor" ports_listening

# ---------------------------------------------------------------- özet

kill "$SERVER_PID" 2>/dev/null; SERVER_PID=""
fails=0; warns=0
say ""
say "ÖZET"
for row in "${RESULTS[@]}"; do
    IFS='|' read -r level name detail _ <<<"$row"
    [ "$level" = "PASS" ] && continue
    [ "$level" = "FAIL" ] && fails=$((fails + 1)) || warns=$((warns + 1))
    # PASS dışındaki satırlar (aşama içinde kaydedilenler dahil) özette yeniden listelenir.
    printf '  %-4s %-26s %s\n' "$level" "$name" "$detail"
done
say "Toplam ${#RESULTS[@]} adım, FAIL=$fails, WARN=$warns"
[ "$fails" -eq 0 ]
