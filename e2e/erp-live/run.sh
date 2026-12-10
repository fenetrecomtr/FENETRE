#!/usr/bin/env bash
# ERP canlı doğrulaması (K8 / Q3): gerçek ERP KOPYASI ile lisans sunucusu test örneği arasında uçtan uca senaryolar.
#
#   ERP orijinali (yalnız OKUNUR) ........ ${ERP_SRC}      -> asla değiştirilmez; çalıştırma yalnız kopyada yapılır
#   ERP kopyası ........................ ${WORK}/erp     -> http://localhost:1114, geçici veritabanı erp_copy_live
#   Lisans sunucusu test örneği ......... bu proje        -> http://localhost:1117, ayrılmış test veritabanı (<DB_TEST_DATABASE>_f)
#
# Kullanım:  ERP_SRC=... ERP_LIVE_ADMIN_USER=<sınırlı hesap> [ERP_LIVE_ADMIN_PASSWORD_FILE=<0600 dosya>] \
#            [ERP_LIVE_DEV_DB=...] [ERP_LIVE_DEV_PORT=...] e2e/erp-live/run.sh [--keep]     (--keep: bitişte çalışma dizinini silmez; hata ayıklama içindir)
# Parola/anahtar yalnızca bellekte ve 0600 geçici dosyalarda durur; iş bitince hepsi silinir.
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
HERE="$ROOT/e2e/erp-live"
ERP_SRC="${ERP_SRC:?ERP_SRC (ERP orijinalinin dizini, yalnız okunur) verilmelidir}"
# 1116 başka bir test takımının (Playwright örneği) portudur: lisans sunucusu test örneği varsayılan 1117'dedir.
SERVER_PORT="${ERP_LIVE_SERVER_PORT:-1117}"
ERP_PORT="${ERP_LIVE_ERP_PORT:-1114}"
# Ayrılmış test veritabanı adı `.env` içindeki DB_TEST_DATABASE değerinden türer (ad koda gömülmez).
SERVER_DB="$(grep '^DB_TEST_DATABASE=' "$ROOT/.env" | head -1 | cut -d= -f2-)_f"
ERP_DB=erp_copy_live
ERP_TEST_DB=erp_copy_testing
ERP_DB_USER=erp_copy_user
KEEP=0; [ "${1:-}" = "--keep" ] && KEEP=1
FAILED=0
SERVER_ENV=()
RUN_ID="$(date +%Y%m%d-%H%M%S)"
WORK="${ERP_LIVE_WORK:-${TMPDIR:-/tmp}/erp-live-$RUN_ID}"
ERP="$WORK/erp"
RESULTS_DIR="$HERE/results/$RUN_ID"
PW_DIR="${PW_MODULE_DIR:-$ROOT/node_modules}"

# shellcheck source=lib/common.sh
source "$HERE/lib/common.sh"
START_EPOCH="$(date +%s)"

for tool in php mysql mysqldump jq rsync zip unzip curl lsof openssl node shasum; do
  command -v "$tool" >/dev/null || { echo "Ön koşul eksik: $tool" >&2; exit 2; }
done

# --- Veritabanı yönetici erişimi: ERP .env dosyası OKUNMAZ; sınırlı bir koşucu hesabı (`e2e_runner` benzeri: yalnız
# geçici `erp_copy_%` veritabanları ve kullanıcılar üzerinde yetkili, kök değil) ortamdan verilir. Parola dosyadan okunur (0600).
RUNNER_USER="${ERP_LIVE_ADMIN_USER:?ERP_LIVE_ADMIN_USER (sınırlı koşucu hesabı) verilmelidir; kök hesap kullanılmaz}"
[ "$RUNNER_USER" != root ] || { echo "Kök hesap kullanılamaz" >&2; exit 2; }
if [ -n "${ERP_LIVE_ADMIN_PASSWORD_FILE:-}" ]; then
  [ "$(stat -f '%Lp' "$ERP_LIVE_ADMIN_PASSWORD_FILE" 2>/dev/null || stat -c '%a' "$ERP_LIVE_ADMIN_PASSWORD_FILE")" = 600 ] || { echo "Parola dosyası 0600 olmalı" >&2; exit 2; }
  MYSQL_PWD="$(cat "$ERP_LIVE_ADMIN_PASSWORD_FILE")"; export MYSQL_PWD
fi
sql() { mysql -u"$RUNNER_USER" -h127.0.0.1 -N -B "$@"; }
# Kıyas noktaları env'den: ERP geliştirme veritabanı adı (yalnız ad; varsayılan ERP .env'deki DB_DATABASE) ve ERP geliştirme portu.
ERP_DEV_DB="${ERP_LIVE_DEV_DB:-$(grep '^DB_DATABASE=' "$ERP_SRC/.env" 2>/dev/null | head -1 | cut -d= -f2-)}"
ERP_DEV_PORT="${ERP_LIVE_DEV_PORT:-}"
# Kıyas noktası belirlenemezse koşu başlamaz: boş ad hem INT2'yi anlamsız kılar hem de kopyadaki ad dönüşümünü bozar.
[ -n "$ERP_DEV_DB" ] || { echo "ERP geliştirme veritabanı adı belirlenemedi: ERP_LIVE_DEV_DB verin ya da ERP kaynağında .env bulunsun."; exit 3; }
FORBIDDEN_DB_PATTERN="${ERP_DEV_DB}${ERP_LIVE_FORBIDDEN_DB_PATTERN:+\|$ERP_LIVE_FORBIDDEN_DB_PATTERN}"

# --- Bitişte her koşulda temizlik --------------------------------------------------------------------------
cleanup() {
  echo "== Temizlik"
  stop_port "$ERP_PORT"; stop_port "$SERVER_PORT"
  sql -e "DROP DATABASE IF EXISTS \`$ERP_DB\`; DROP DATABASE IF EXISTS \`$ERP_TEST_DB\`; DROP USER IF EXISTS '$ERP_DB_USER'@'localhost';" 2>/dev/null
  # Sunucu test veritabanı: kendi şeması boşaltılır (yalnızca *_testing_* adı, TestSafety ile aynı kural).
  [ ${#SERVER_ENV[@]} -gt 0 ] && case "$SERVER_DB" in *_testing_*) (cd "$ROOT" && env ${SERVER_ENV[@]+"${SERVER_ENV[@]}"} php artisan db:wipe --force >/dev/null 2>&1);; esac
  [ "$KEEP" = 1 ] || rm -rf "$WORK"
  unset MYSQL_PWD
}

# --- 1. Korumalar --------------------------------------------------------------------------------------------
echo "== Korumalar"
for port in $ERP_PORT $SERVER_PORT; do
  lsof -ti "tcp:$port" -sTCP:LISTEN >/dev/null 2>&1 && { echo "Port $port dolu; koşu iptal." >&2; exit 2; }
done
[ -f "$ERP_SRC/artisan" ] || { echo "ERP orijinali bulunamadı" >&2; exit 2; }
case "$WORK" in "$ERP_SRC"*|"$ROOT"*) echo "Çalışma dizini proje/ERP altında olamaz" >&2; exit 2;; esac
case "$SERVER_DB" in *_testing_f) ;; *) echo "Sunucu veritabanı beklenen değil" >&2; exit 2;; esac
# Korumalar geçti: çalışma dizini oluşturulur ve temizlik tuzağı yalnız burada kurulur.
# Koruma çıkışları temizliği tetiklemez (geliştirme veritabanı ve yabancı süreçler etkilenmez).
mkdir -p "$RESULTS_DIR" "$WORK"
chmod 700 "$WORK"
trap cleanup EXIT
# ERP geliştirme portu ve veritabanı kıyas noktası: koşu sonunda aynı olmalı.
ORIG_DB_STAMP="$(sql -e "SELECT IFNULL(MAX(UPDATE_TIME),'none'), COUNT(*) FROM information_schema.tables WHERE table_schema='$ERP_DEV_DB'" 2>/dev/null)"
ORIG_DEV_PORT="$([ -n "$ERP_DEV_PORT" ] && lsof -ti "tcp:$ERP_DEV_PORT" -sTCP:LISTEN 2>/dev/null | tr '\n' ' ')"
touch "$WORK/.start-marker"
sleep 1
record guard pass "Korumalar" "portlar boş ($ERP_PORT/$SERVER_PORT), çalışma dizini dışarıda, sunucu DB=$SERVER_DB"

# --- 2. Lisans sunucusu test örneği ($SERVER_PORT) ------------------------------------------------------------------
echo "== Lisans sunucusu ($SERVER_PORT)"
mkdir -p "$WORK/keys" "$WORK/srv-storage/app/private" "$WORK/srv-storage/framework/"{cache/data,sessions,views,testing} "$WORK/srv-storage/logs"
chmod 700 "$WORK/keys"
SERVER_ENV=(
  "APP_ENV=local" "APP_DEBUG=false" "APP_URL=http://localhost:$SERVER_PORT" "DB_DATABASE=$SERVER_DB"
  "LARAVEL_STORAGE_PATH=$WORK/srv-storage" "LICENSE_SIGNING_KEYS_DIRECTORY=$WORK/keys" "LICENSE_SIGNING_BITS=2048"
  "LICENSE_LIMIT_CHECK=1000" "LICENSE_LIMIT_ACTIVATE=1000" "LICENSE_LIMIT_ACTIVATE_IP=1000" "LICENSE_LIMIT_UPDATE=1000" "LICENSE_LIMIT_PACKAGE=1000" "LICENSE_LIMIT_MODULE=1000" "LICENSE_LIMIT_GLOBAL=10000"
  "QUEUE_CONNECTION=sync" "MAIL_MAILER=log" "LOG_CHANNEL=single" "SESSION_DRIVER=array" "CACHE_STORE=file" "BROADCAST_CONNECTION=log"
  "SUPPORT_IMAP_ENABLED=false" "SCOUT_DRIVER=null" "MONITORING_HEARTBEAT_ENABLED=false"
)
sart() { (cd "$ROOT" && env "${SERVER_ENV[@]}" php artisan "$@"); }
sops() { (cd "$ROOT" && env "${SERVER_ENV[@]}" php tests/Support/ErpLive/server-ops.php "$@"); }
start_server() {
  (cd "$ROOT/public" && env "${SERVER_ENV[@]}" PHP_CLI_SERVER_WORKERS=4 nohup php -d variables_order=EGPCS -S "localhost:$SERVER_PORT" "$ROOT/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php" >>"$WORK/server-http.log" 2>&1 &)
  wait_http "http://localhost:$SERVER_PORT/up"
}

sart migrate:fresh --force >"$WORK/server-migrate.log" 2>&1 || { echo "Sunucu migrate hatası"; tail -5 "$WORK/server-migrate.log"; exit 3; }
sart licensing:keys:generate --kid=erp-live-a --bits=2048 >"$WORK/server-keygen.log" 2>&1 || { echo "Anahtar üretimi hatası"; tail -5 "$WORK/server-keygen.log"; exit 3; }
sart db:seed --class=SupportDefaultsSeeder --force >"$WORK/server-seed.log" 2>&1 || { echo "Destek varsayılanları tohumlanamadı"; tail -5 "$WORK/server-seed.log"; exit 3; }
sops public-key --out="$WORK/license-public.pem" >/dev/null
sops seed >/dev/null
start_server || { echo "Sunucu başlamadı"; exit 3; }
record server pass "Lisans sunucusu test örneği ayakta" "http://localhost:$SERVER_PORT/up 200; RSA-2048 anahtar; DB=$SERVER_DB"

KEY_FILE="$WORK/license.key"
ISSUED="$(sops issue --key-file="$KEY_FILE" --grace=7)"
LIC="$(jq -r .license <<<"$ISSUED")"

# --- 3. ERP kopyası ------------------------------------------------------------------------------------------
echo "== ERP kopyası ($ERP_PORT)"
mkdir -p "$ERP"
rsync -a --exclude node_modules --exclude .git --exclude .env --exclude '.env.*' --exclude auth.json --exclude backup --exclude '*.sql' \
  --exclude 'storage/*' --exclude 'bootstrap/cache/*' --exclude public/storage --exclude public/hot "$ERP_SRC/" "$ERP/"
cp "$ERP_SRC/.env.example" "$ERP/.env.example"
mkdir -p "$ERP/storage/app/public" "$ERP/storage/framework/"{cache/data,sessions,views,testing} "$ERP/storage/logs" "$ERP/bootstrap/cache"
touch "$ERP/bootstrap/cache/.gitignore"

# Kopya içinde dev veritabanına işaret eden her şey geçici adlara çevrilir (yalnız KOPYA dosyaları).
sed -i '' -e "s/${ERP_DEV_DB}_testing/$ERP_TEST_DB/g" -e "s/$ERP_DEV_DB/$ERP_DB/g" -e "s/^DB_USERNAME=root/DB_USERNAME=$ERP_DB_USER/" "$ERP/.env.example" "$ERP/phpunit.xml"
if grep -rIl "$FORBIDDEN_DB_PATTERN" "$ERP/.env.example" "$ERP/phpunit.xml" "$ERP/config" >/dev/null 2>&1; then
  record guard-copy fail "ERP kopyasında dev/prod veritabanı adı kaldı" "$(grep -rIl "$FORBIDDEN_DB_PATTERN" "$ERP/.env.example" "$ERP/phpunit.xml" "$ERP/config" | head -3 | tr '\n' ' ')"; exit 3
fi

ERP_DB_PASS="$(openssl rand -hex 16)"
sql <<SQL
DROP DATABASE IF EXISTS \`$ERP_DB\`; DROP DATABASE IF EXISTS \`$ERP_TEST_DB\`;
CREATE DATABASE \`$ERP_DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE \`$ERP_TEST_DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
DROP USER IF EXISTS '$ERP_DB_USER'@'localhost';
CREATE USER '$ERP_DB_USER'@'localhost' IDENTIFIED BY '$ERP_DB_PASS';
GRANT ALL PRIVILEGES ON \`erp\_copy\_%\`.* TO '$ERP_DB_USER'@'localhost';
-- ERP'nin salt-ekleme tetikleyicileri (CREATE TRIGGER) ikili günlük açıkken SUPER ister; yalnızca bu geçici kullanıcıya, iş bitince DROP USER.
GRANT SUPER ON *.* TO '$ERP_DB_USER'@'localhost';
SQL
GRANTS="$(MYSQL_PWD="$ERP_DB_PASS" mysql -u"$ERP_DB_USER" -h127.0.0.1 -N -B -e 'SHOW GRANTS' | grep -v USAGE)"
case "$GRANTS" in *copy*'%`.*'*) :;; *) echo "Beklenmeyen yetki: $GRANTS"; exit 3;; esac
[ "$(echo "$GRANTS" | wc -l | tr -d ' ')" = 2 ] || { echo "Beklenmeyen ek yetki"; exit 3; }

# Süreç ortamı: DB kimliği gerçek ortam değişkenidir (dosyaya yazılmaz) ve .env'den üstündür.
ERP_ENV=(
  "APP_ENV=local" "APP_DEBUG=false" "APP_URL=http://localhost:$ERP_PORT" "LICENSE_ENFORCE=true" "INSTALL_ENFORCE=true"
  "LICENSE_SERVER_URL=http://localhost:$SERVER_PORT/license" "LICENSE_PUBLIC_KEY_PATH=$WORK/license-public.pem"
  "UPDATE_WORK_PATH=$ERP/storage/app/updates" "UPDATE_BACKUP_PATH=$ERP/storage/app/backups"
  "QUEUE_CONNECTION=sync" "MAIL_MAILER=log" "DB_HOST=127.0.0.1" "DB_PORT=3306" "DB_DATABASE=$ERP_DB"
  "DB_USERNAME=$ERP_DB_USER" "DB_PASSWORD=$ERP_DB_PASS" "BROADCAST_CONNECTION=log" "SCOUT_DRIVER=null"
)
eart() { (cd "$ERP" && env "${ERP_ENV[@]}" php artisan "$@"); }
eops() { env "${ERP_ENV[@]}" php "$HERE/lib/erp-ops.php" "$ERP" "$@"; }
start_erp() {
  (cd "$ERP/public" && env "${ERP_ENV[@]}" PHP_CLI_SERVER_WORKERS=4 nohup php -d variables_order=EGPCS -S "localhost:$ERP_PORT" "$ERP/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php" >>"$WORK/erp-http.log" 2>&1 &)
  wait_http "http://localhost:$ERP_PORT/install"
}
start_erp || { echo "ERP kopyası başlamadı"; exit 3; }
record erp-copy pass "ERP kopyası ayakta (kurulmamış, install.lock yok)" "http://localhost:$ERP_PORT; DB=$ERP_DB (kopyaya özel kullanıcı, yalnız erp_copy_% yetkisi)"

# Hata ayıklama kancası: ERP_LIVE_PAUSE=1 ile kurulum sonrası bekler (sunucular ayakta; Ctrl-C ile temizlik çalışır).
[ "${ERP_LIVE_PAUSE:-0}" = 1 ] && { echo "PAUSED WORK=$WORK"; sleep 3000; }

# --- S1: kurulum sihirbazında lisans anahtarı + alan adı doğrulaması (aktivasyon) -----------------------------
echo "== S1 Kurulum sihirbazı ve aktivasyon"
ADMIN_PASS="Aa1!$(openssl rand -hex 10)"
WZ="$(ERP_BASE_URL="http://localhost:$ERP_PORT" ERP_TOKEN_FILE="$ERP/storage/app/install.token" WZ_DB_NAME="$ERP_DB" WZ_DB_USER="$ERP_DB_USER" WZ_DB_PASS="$ERP_DB_PASS" \
  WZ_KEY_FILE="$KEY_FILE" WZ_ADMIN_EMAIL="admin@example.test" WZ_ADMIN_PASS="$ADMIN_PASS" OUT_DIR="$RESULTS_DIR" PW_MODULE_DIR="$PW_DIR" node "$HERE/lib/wizard.mjs" 2>&1 | tail -1)"
echo "$WZ" | mask > "$RESULTS_DIR/s1-wizard.json"
if [ "$(jq -r '.ok // false' <<<"$WZ" 2>/dev/null)" = true ]; then
  record S1a pass "Sihirbaz: lisans adımı anahtarı kabul etti, kurulum tamamlandı" "adımlar: $(jq -r '.steps|join(">")' <<<"$WZ")"
else
  record S1a fail "Sihirbaz tamamlanamadı" "$(jq -r '.error // "?"' <<<"$WZ" 2>/dev/null) | adımlar: $(jq -r '.steps|join(">")' <<<"$WZ" 2>/dev/null)"
  FAILED=1
fi
S1="$(eops state)"; D="$(sops dump "$LIC")"
expect_eq S1b "ERP lisans durumu = active (önbellek)" active "$(jq -r .cache.status <<<"$S1")"
expect_eq S1c "ERP açık modüller = lisans yetkileri (production,hr)" "hr,production" "$(jq -r '.entitled|sort|join(",")' <<<"$S1")"
expect_eq S1d "Sunucuda 1 aktif bağ, alan adı localhost" "localhost:active:1" "$(jq -r '.activations[0]|"\(.domain):\(.status):\(.count)"' <<<"$D")"
expect_eq S1e "Sunucuda kurulum kaydı otomatik açıldı" 1 "$(jq -r .installations <<<"$D")"

# Alan adı kilidi (KI-077/5): aynı anahtar ikinci alan adında.
M="$(eops activate 127.0.0.1 --key-file="$KEY_FILE")"
expect_eq S1f "İkinci alan adı: domain_mismatch" domain_mismatch "$(jq -r .result <<<"$M")"
expect_eq S1g "Yanlış alan adı çalışan lisansı bozmadı (önbellek active)" active "$(jq -r .cache.status <<<"$M")"
# Bağ sıfırlama (KI-077/6).
sops reset-binding "$LIC" >/dev/null
C="$(eops check)"
record S1h info "Bağ sıfırlandıktan sonra ERP günlük kontrolü (gözlem)" "check=$(jq -r .result <<<"$C")"
A="$(eops activate localhost --key-file="$KEY_FILE")"
expect_eq S1i "Bağ sıfırlandıktan sonra yeniden etkinleştirme: active" active "$(jq -r .result <<<"$A")"
expect_eq S1j "Sunucuda etkinleştirme sayısı 2" 2 "$(sops dump "$LIC" | jq -r '.activations|map(select(.domain=="localhost"))[0].count')"

# --- S2: günlük kontrol ve grace ---------------------------------------------------------------------------
echo "== S2 Günlük kontrol ve grace"
C="$(eops check)"
expect_eq S2a "Günlük kontrol: active, yetkiler korunur" "active:hr,production" "$(jq -r '"\(.result):\(.entitled|sort|join(","))"' <<<"$C")"
N0="$(eops state | jq -r .notifications)"
stop_port "$SERVER_PORT"
eops check >/dev/null
S="$(eops state)"
expect_eq S2b "Sunucu kapalı: son iyi cevapla çalışır (modüller açık)" "hr,production" "$(jq -r '.entitled|sort|join(",")' <<<"$S")"
N1="$(jq -r .notifications <<<"$S")"
eops check >/dev/null; N2="$(eops state | jq -r .notifications)"
if [ "$N1" != null ]; then
  expect_eq S2c "Ulaşılamadı bildirimi tek kez (ikinci denemede yeni bildirim yok)" "$((N0+1)):$((N0+1))" "$N1:$N2"
else
  record S2c not-verified "Bildirim sayısı okunamadı" "notifications tablosu yok"
fi
eops time-forward 3 >/dev/null
expect_eq S2d "3 gün sonra (grace 7 gün içinde) modüller açık" "hr,production" "$(eops check | jq -r '.entitled|sort|join(",")')"
eops time-forward 6 >/dev/null
G="$(eops check)"
expect_eq S2e "9 gün sonra (grace aşıldı) modüller kapalı, çekirdek açık" "[]:core-open" "$(jq -c '.entitled' <<<"$G"):$([ "$(jq -r .license_rows <<<"$(eops state)")" = 1 ] && echo core-open)"
start_server || { echo "Sunucu yeniden başlamadı"; exit 3; }
expect_eq S2f "Sunucu dönünce kontrol active ve modüller geri" "active:hr,production" "$(eops check | jq -r '"\(.result):\(.entitled|sort|join(","))"')"

# --- S3: modül yetkisi çekme ve Modüller sayfası durumları -----------------------------------------------------
echo "== S3 Modül yetkileri"
for m in tr_compliance hr accounting; do eart modules:switch $m off >>"$WORK/switch.log" 2>&1; done
eart modules:switch production on >>"$WORK/switch.log" 2>&1
ST="$(eops state)"
expect_eq S3a "Modüller (hr/accounting kapatıldı): production=active, hr=activatable, accounting=locked" "active:activatable:locked" "$(jq -r '.modules|"\(.production):\(.hr):\(.accounting)"' <<<"$ST")"
sops grant "$LIC" accounting >/dev/null
sops deny "$LIC" hr >/dev/null
eops time-forward 1 >/dev/null   # ertesi gün
C="$(eops check)"; ST="$(eops state)"
expect_eq S3b "Ertesi kontrol: accounting eklendi, hr çıkarıldı" "accounting,production" "$(jq -r '.entitled|sort|join(",")' <<<"$C")"
expect_eq S3c "Modüller sayfası: accounting=activatable, hr=locked, production=active" "activatable:locked:active" "$(jq -r '.modules|"\(.accounting):\(.hr):\(.production)"' <<<"$ST")"
sops clear-exception "$LIC" accounting >/dev/null; sops clear-exception "$LIC" hr >/dev/null
eops time-forward 1 >/dev/null
expect_eq S3d "İstisnalar kalkınca plan yetkileri geri döner" "hr,production" "$(eops check | jq -r '.entitled|sort|join(",")')"
eart modules:switch production off >>"$WORK/switch.log" 2>&1

# --- S4: imzalı güncelleme paketi -------------------------------------------------------------------------------
echo "== S4 Güncelleme"
U="$(eops latest-version)"; expect_eq S4a "Yayımlı sürüm yokken güncelleme önerilmez" null "$(jq -r .latest <<<"$U")"
HASH0="$(tree_hash "$ERP")"
"$HERE/lib/build-package.sh" bad-late 9.9.7 "$WORK/pkg-bad.zip" "$ERP"
if sart licensing:releases:import 9.9.7 "$WORK/pkg-bad.zip" --publish >"$WORK/rel-bad.log" 2>&1; then
  eart update:run >"$WORK/update-bad.log" 2>&1; CODE=$?
  expect_eq S4b "Bozuk paket (geç aşamada çöker): update:run başarısız" 1 "$CODE"
  expect_eq S4c "Bozuk paket: dosya ağacı öncesi=sonrası (tam geri dönüş)" "$HASH0" "$(tree_hash "$ERP")"
  expect_eq S4d "Bozuk paket: ERP sürümü değişmedi ve uygulama çalışıyor" "1.0.0:200" "$(grep -o "'current' => '[0-9.]*'" "$ERP/config/version.php" | grep -o '[0-9.]*' | tr -d '\n'):$(curl -s -o /dev/null -w '%{http_code}' --max-time 20 "http://localhost:$ERP_PORT/up")"
  sart licensing:releases:withdraw 9.9.7 --reason="erp-live" >/dev/null 2>&1
else
  record S4b fail "Sunucu sentetik paketi içe aktaramadı" "$(mask < "$WORK/rel-bad.log" | tail -2 | tr '\n' ' ')"; FAILED=1
fi

"$HERE/lib/build-package.sh" good 9.9.8 "$WORK/pkg-tamper.zip" "$ERP"
if sart licensing:releases:import 9.9.8 "$WORK/pkg-tamper.zip" --publish >"$WORK/rel-tamper.log" 2>&1; then
  PKG_FILE="$(find "$WORK/srv-storage/app/private/releases/9.9.8" -type f | head -1)"
  # Yayımlanmış paketin bir baytı diskte DEĞİŞTİRİLİR (boyut aynı kalır; sona ekleme Content-Length ile zaten kesilirdi).
  printf 'X' | dd of="$PKG_FILE" bs=1 seek=200 conv=notrunc 2>/dev/null
  HASH1="$(tree_hash "$ERP")"
  eart update:run >"$WORK/update-tamper.log" 2>&1; CODE=$?
  expect_eq S4e "Bayt bozulmuş paket: update:run reddeder" 1 "$CODE"
  expect_eq S4f "Bayt bozulmuş paket: hiçbir dosya değişmedi" "$HASH1" "$(tree_hash "$ERP")"
  sart licensing:releases:withdraw 9.9.8 --reason="erp-live" >/dev/null 2>&1
else
  record S4e fail "Sunucu paketi içe aktaramadı" "$(mask < "$WORK/rel-tamper.log" | tail -2 | tr '\n' ' ')"; FAILED=1
fi

"$HERE/lib/build-package.sh" good 9.9.9 "$WORK/pkg-good.zip" "$ERP"
ENV_HASH="$(shasum "$ERP/.env" | cut -d' ' -f1)"
if sart licensing:releases:import 9.9.9 "$WORK/pkg-good.zip" --publish >"$WORK/rel-good.log" 2>&1; then
  U="$(eops latest-version)"
  expect_eq S4g "Güncelleme önerisi: 9.9.9 (imzalı cevap doğrulandı)" 9.9.9 "$(jq -r .latest <<<"$U")"
  eart update:run >"$WORK/update-good.log" 2>&1; CODE=$?
  expect_eq S4h "İyi paket: update:run başarılı" 0 "$CODE"
  expect_eq S4i "Sürüm 9.9.9, işaret dosyası geldi, .env korundu, yeni tablo migrate edildi" "9.9.9:yes:same:1" \
    "$(grep -o "'current' => '[0-9.]*'" "$ERP/config/version.php" | grep -o '[0-9.]*' | tr -d '\n'):$([ -f "$ERP/public/erp-live-marker.txt" ] && echo yes):$([ "$(shasum "$ERP/.env" | cut -d' ' -f1)" = "$ENV_HASH" ] && echo same):$(sql -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$ERP_DB' AND table_name='erp_live_markers'")"
  expect_eq S4j "Güncelleme sonrası uygulama ayakta (/up 200) ve yedek alındı" "200:yes" "$(curl -s -o /dev/null -w '%{http_code}' --max-time 20 "http://localhost:$ERP_PORT/up"):$([ -n "$(find "$ERP/storage/app/backups" -type f 2>/dev/null | head -1)" ] && echo yes)"
  # Kuru (zararsız) kontrol: yeni sürümde tekrar öneri yok.
  expect_eq S4k "Güncellemeden sonra yeni öneri yok" null "$(eops latest-version | jq -r .latest)"
else
  record S4g fail "Sunucu iyi paketi içe aktaramadı" "$(mask < "$WORK/rel-good.log" | tail -2 | tr '\n' ' ')"; FAILED=1
fi

# --- S5: lisans pasifleştirme -----------------------------------------------------------------------------------
echo "== S5 Pasifleştirme"
USERS0="$(eops state | jq -r .users)"
sops suspend "$LIC" >/dev/null
C="$(eops check)"
expect_eq S5a "Askıya alınınca ERP: suspended, modüller hemen kapalı" "suspended:[]" "$(jq -r .result <<<"$C"):$(jq -c .entitled <<<"$C")"
expect_eq S5b "ERP verisi duruyor (kullanıcı sayısı aynı)" "$USERS0" "$(eops state | jq -r .users)"
sops reactivate "$LIC" >/dev/null
expect_eq S5c "Yeniden etkinleştirme: active ve modüller geri" "active:hr,production" "$(eops check | jq -r '"\(.result):\(.entitled|sort|join(","))"')"
sops revoke "$LIC" >/dev/null
C="$(eops check)"
record S5d info "İptal (revoked) edilen lisansta ERP davranışı (gözlem)" "result=$(jq -r .result <<<"$C") entitled=$(jq -c .entitled <<<"$C")"
sops reactivate "$LIC" >/dev/null; eops check >/dev/null

# --- S6: ERP'den destek bileti açma ucu ---------------------------------------------------------------------------
echo "== S6 Destek ucu"
KEYVAL="$(cat "$KEY_FILE")"
BODY="$(jq -cn --arg key "$KEYVAL" --arg domain localhost --arg idem "erplive$RUN_ID" '{key:$key,domain:$domain,subject:"ERP canli dogrulama",message:"Test bileti",contact_name:"ERP Live",contact_email:"erp-live@example.test",erp_version:"9.9.9",idempotency_key:$idem}')"
T1="$(curl -s -o "$WORK/t1.json" -w '%{http_code}' -H 'Content-Type: application/json' -H 'Accept: application/json' -d "$BODY" "http://localhost:$SERVER_PORT/api/support/v1/tickets")"
T2="$(curl -s -o "$WORK/t2.json" -w '%{http_code}' -H 'Content-Type: application/json' -H 'Accept: application/json' -d "$BODY" "http://localhost:$SERVER_PORT/api/support/v1/tickets")"
expect_eq S6a "Bilet açma: 201, tekrarda (aynı idempotency_key) 200" "201:200" "$T1:$T2"
expect_eq S6b "Sunucuda tek bilet oluştu" 1 "$(sops dump "$LIC" | jq -r .support_tickets)"
BAD="$(curl -s -o /dev/null -w '%{http_code}' -H 'Content-Type: application/json' -H 'Accept: application/json' -d "$(jq -c '.key="XXXXX-XXXXX-XXXXX-XXXXX-XXXXX"' <<<"$BODY")" "http://localhost:$SERVER_PORT/api/support/v1/tickets")"
record S6c info "Geçersiz anahtarla bilet açma reddi (HTTP durum)" "http=$BAD"
unset KEYVAL BODY
if grep -rIq "support/v1" "$ERP/modules" "$ERP/app" "$ERP/routes" 2>/dev/null; then
  record S6d info "ERP kopyasında destek ucu istemcisi bulundu" "dosya var"
else
  record S6d info "ERP kopyasında bu uca konuşan istemci kodu YOK (uç sözleşme düzeyinde doğrulandı; ERP tarafı özelliği henüz yok)" "grep support/v1 -> eşleşme yok"
fi

# --- S7: izleme (kurulum görünürlüğü) ---------------------------------------------------------------------------
echo "== S7 İzleme"
sart monitoring:sync-installations >"$WORK/mon-sync.log" 2>&1
D="$(sops dump "$LIC")"
expect_eq S7a "Aktivasyon kurulum kaydına bağlandı (installation_id dolu) ve sürüm raporlandı" "true" "$(jq -r '.activations|map(select(.status=="active"))[0]|(.installation_id!=null)' <<<"$D")"
expect_eq S7b "İzleme: kurulum için izleyici oluştu" 1 "$(jq -r .monitors <<<"$D")"
record S7c info "ERP heartbeat istemcisi" "ERP kopyasında heartbeat istemcisi yok; sunucu heartbeat ucu varsayılan KAPALI; görünürlük lisans kontrolünden (last_seen/sürüm) gelir"

# --- 8. ERP orijinali ve geliştirme ortamı etkilenmedi -------------------------------------------------------------------------
echo "== Bütünlük"
CHANGED="$(find "$ERP_SRC" \( -path "$ERP_SRC/node_modules" -o -path "$ERP_SRC/vendor" \) -prune -o -type f -newer "$WORK/.start-marker" -print 2>/dev/null | head -5)"
expect_eq INT1 "ERP orijinalinde koşu başlangıcından sonra değişen dosya yok" "" "$CHANGED"
expect_eq INT2 "ERP dev veritabanı tablo güncelleme damgası değişmedi" "$ORIG_DB_STAMP" "$(sql -e "SELECT IFNULL(MAX(UPDATE_TIME),'none'), COUNT(*) FROM information_schema.tables WHERE table_schema='$ERP_DEV_DB'" 2>/dev/null)"
if [ -n "$ERP_DEV_PORT" ]; then
  expect_eq INT3 "ERP geliştirme portundaki süreç durumu aynı" "$ORIG_DEV_PORT" "$(lsof -ti "tcp:$ERP_DEV_PORT" -sTCP:LISTEN 2>/dev/null | tr '\n' ' ')"
else
  record INT3 not-verified "ERP geliştirme portu verilmedi" "ERP_LIVE_DEV_PORT ile kıyas noktası verilirse doğrulanır"
fi

# --- Özet ---------------------------------------------------------------------------------------------------------
jq -s --arg run "$RUN_ID" --arg erp_version "$(grep -o "'current' => '[0-9.]*'" "$ERP_SRC/config/version.php" | grep -o '[0-9.]*' | tr -d '\n')" \
  '{run:$run, erp_original_version:$erp_version, passed:(map(select(.status=="pass"))|length), failed:(map(select(.status=="fail"))|length), results:.}' \
  "$RESULTS_DIR/results.jsonl" > "$RESULTS_DIR/summary.json"
{
  echo "# ERP canlı doğrulama: $RUN_ID"; echo
  echo "| Kimlik | Durum | Başlık | Kanıt |"; echo "|---|---|---|---|"
  jq -r '.results[]|"| \(.id) | \(.status) | \(.title) | \(.evidence|gsub("\\|";"/")) |"' "$RESULTS_DIR/summary.json"
} > "$RESULTS_DIR/summary.md"
for f in server-migrate server-keygen update-bad update-tamper update-good switch mon-sync; do [ -f "$WORK/$f.log" ] && mask < "$WORK/$f.log" | tail -40 > "$RESULTS_DIR/$f.log"; done
echo "== Sonuç: geçen $(jq .passed "$RESULTS_DIR/summary.json"), kalan $(jq .failed "$RESULTS_DIR/summary.json") -> $RESULTS_DIR/summary.md"
[ "$FAILED" = 0 ]
