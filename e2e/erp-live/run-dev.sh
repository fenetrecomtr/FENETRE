#!/usr/bin/env bash
# ERP canlı doğrulaması, GELİŞTİRME sunucusu kipi (K8 / Q3 tamamlayıcısı): gerçek ERP KOPYASI, çalışan geliştirme lisans
# sunucusuna (LICENSE_SERVER_URL) karşı activate / check / module-request / update-check / update-download akışlarını koşar.
#
#   ERP orijinali (yalnız OKUNUR) ........ ${ERP_SRC}   -> asla değiştirilmez; çalıştırma yalnız geçici kopyada yapılır
#   ERP kopyası ........................ ${WORK}/erp  -> http://localhost:${ERP_LIVE_ERP_PORT:-1114}
#   ERP kopyası veritabanı ............. kopyanın içindeki SQLite dosyası (hiçbir MySQL veritabanı/hesabı gerekmez; kopyayla birlikte silinir)
#   Lisans sunucusu .................... ${LICENSE_SERVER_URL:-bu projenin APP_URL adresi} (değiştirilmez/yeniden başlatılmaz)
#
# `run.sh` ayrı bir sunucu örneği kurar ve sınırlı bir MySQL yönetici hesabı ister; bu betik ise hiçbir veritabanı oluşturmaz.
# ERP'nin salt-ekleme tetikleyicileri yalnız MySQL'de kurulur (SUPER gerektirir); SQLite kipinde atlanır, lisans akışı aynıdır.
# Sunucuya yalnız işaretli test verisi yazılır (`lib/dev-ops.php`) ve bitişte silinir.
#
# Kullanım:  ERP_SRC=... [LICENSE_SERVER_URL=http://localhost:1113] e2e/erp-live/run-dev.sh [--keep]
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
HERE="$ROOT/e2e/erp-live"
ERP_SRC="${ERP_SRC:?ERP_SRC (ERP orijinalinin dizini, yalnız okunur) verilmelidir}"
ERP_PORT="${ERP_LIVE_ERP_PORT:-1114}"
SERVER_BASE="${LICENSE_SERVER_URL:-$(grep '^APP_URL=' "$ROOT/.env" | head -1 | cut -d= -f2-)}"
SERVER_BASE="${SERVER_BASE%/}"
KEEP=0; [ "${1:-}" = "--keep" ] && KEEP=1
FAILED=0
RUN_ID="$(date +%Y%m%d-%H%M%S)"
WORK="${ERP_LIVE_WORK:-${TMPDIR:-/tmp}/erp-live-dev-$RUN_ID}"
ERP="$WORK/erp"
RESULTS_DIR="${ERP_LIVE_RESULTS_DIR:-$ROOT/../qa/erp-live-results-dev}/$RUN_ID"
PW_DIR="${PW_MODULE_DIR:-$ROOT/node_modules}"

# shellcheck source=lib/common.sh
source "$HERE/lib/common.sh"
mkdir -p "$RESULTS_DIR" "$WORK"; chmod 700 "$WORK"
START_EPOCH="$(date +%s)"

for tool in php jq rsync zip unzip curl lsof openssl node shasum; do
  command -v "$tool" >/dev/null || { echo "Ön koşul eksik: $tool" >&2; exit 2; }
done

dops() { (cd "$ROOT" && php "$HERE/lib/dev-ops.php" "$@"); }
# Sürüm komutları, bu koşuya özel (atılabilir) çevrimdışı sürüm anahtarının genel anahtarını doğrulayıcı olarak kullanır;
# gerçek çevrimdışı sürüm anahtarına ve sunucu yapılandırmasına dokunulmaz.
sart() { (cd "$ROOT" && LICENSE_RELEASE_VERIFICATION_KEY_FILE="$WORK/release-offline-public.pem" php artisan "$@"); }

# Paketi içe aktarır, çevrimdışı anahtarla imzalar ve yayımlar (üretim sürüm yayın akışının aynısı).
publish_release() {
  local version="$1" zip="$2" message
  sart licensing:releases:import "$version" "$zip" >"$WORK/rel-$version.log" 2>&1 || return 1
  message="$(sart licensing:releases:sign "$version" --message)"
  printf '%s' "$message" | openssl dgst -sha256 -sign "$WORK/release-offline.pem" | base64 > "$WORK/release-$version.sig"
  sart licensing:releases:sign "$version" "$WORK/release-$version.sig" >>"$WORK/rel-$version.log" 2>&1 || return 1
  sart licensing:releases:publish "$version" >>"$WORK/rel-$version.log" 2>&1
}

cleanup() {
  echo "== Temizlik"
  stop_port "$ERP_PORT"
  sart licensing:releases:withdraw 9.9.9 --reason=erp-live-dev >/dev/null 2>&1
  dops cleanup-releases 9.9.7 9.9.8 9.9.9 >"$WORK/cleanup-releases.json" 2>&1
  dops cleanup --state="$WORK/state.json" >"$WORK/cleanup.json" 2>&1
  [ -f "$WORK/cleanup.json" ] && mask < "$WORK/cleanup.json" > "$RESULTS_DIR/cleanup.json"
  [ "$KEEP" = 1 ] || rm -rf "$WORK"
}
ERP_ENV=()
trap cleanup EXIT

# --- 1. Korumalar --------------------------------------------------------------------------------------------
echo "== Korumalar"
lsof -ti "tcp:$ERP_PORT" -sTCP:LISTEN >/dev/null 2>&1 && { echo "Port $ERP_PORT dolu; koşu iptal." >&2; trap - EXIT; exit 2; }
[ -f "$ERP_SRC/artisan" ] || { echo "ERP orijinali bulunamadı" >&2; trap - EXIT; exit 2; }
case "$WORK" in "$ERP_SRC"*|"$ROOT"*) echo "Çalışma dizini proje/ERP altında olamaz" >&2; trap - EXIT; exit 2;; esac
curl -s -o /dev/null --max-time 5 "$SERVER_BASE/up" || { echo "Lisans sunucusu ($SERVER_BASE) yanıt vermiyor" >&2; trap - EXIT; exit 2; }
touch "$WORK/.start-marker"; sleep 1
record guard pass "Korumalar" "port $ERP_PORT boş, sunucu $SERVER_BASE/up yanıt veriyor, ERP DB=SQLite (kopya içi), çalışma dizini dışarıda"

# --- 2. Sunucu verisi ve anahtarı --------------------------------------------------------------------------------------
echo "== Sunucu hazırlığı"
openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out "$WORK/release-offline.pem" 2>/dev/null && chmod 600 "$WORK/release-offline.pem"
openssl pkey -in "$WORK/release-offline.pem" -pubout -out "$WORK/release-offline-public.pem" 2>/dev/null
dops seed --state="$WORK/state.json" >"$WORK/seed.json" || { echo "Test verisi kurulamadı"; exit 3; }
dops public-key --out="$WORK/license-public.pem" >"$WORK/pubkey.json" || { echo "Genel anahtar alınamadı (imza anahtarı kurulu mu?)"; exit 3; }
KEY_FILE="$WORK/license.key"
LIC="$(dops issue --key-file="$KEY_FILE" --grace=7 | jq -r .license)"
record server pass "Sunucuda test lisansı üretildi; ERP'ye verilecek genel anahtar sunucudan alındı" "$(jq -c '{kid,fingerprint}' "$WORK/pubkey.json") katalogda eklenen modüller: $(jq -c .created_modules "$WORK/seed.json")"

# --- 3. ERP kopyası ------------------------------------------------------------------------------------------
echo "== ERP kopyası ($ERP_PORT)"
mkdir -p "$ERP"
rsync -a --exclude node_modules --exclude .git --exclude .env --exclude '.env.*' --exclude auth.json --exclude backup --exclude '*.sql' \
  --exclude 'storage/*' --exclude 'bootstrap/cache/*' --exclude public/storage --exclude public/hot "$ERP_SRC/" "$ERP/"
cp "$ERP_SRC/.env.example" "$ERP/.env.example"
mkdir -p "$ERP/storage/app/public" "$ERP/storage/framework/"{cache/data,sessions,views,testing} "$ERP/storage/logs" "$ERP/bootstrap/cache"
touch "$ERP/bootstrap/cache/.gitignore"

ERP_ENV=(
  "APP_ENV=local" "APP_DEBUG=false" "APP_URL=http://localhost:$ERP_PORT" "LICENSE_ENFORCE=true" "INSTALL_ENFORCE=true"
  "LICENSE_SERVER_URL=$SERVER_BASE/license" "LICENSE_PUBLIC_KEY_PATH=$WORK/license-public.pem"
  "UPDATE_WORK_PATH=$ERP/storage/app/updates" "UPDATE_BACKUP_PATH=$ERP/storage/app/backups"
  "QUEUE_CONNECTION=sync" "MAIL_MAILER=log" "BROADCAST_CONNECTION=log" "SCOUT_DRIVER=null"
)
eart() { (cd "$ERP" && env "${ERP_ENV[@]}" php artisan "$@"); }
eops() { env "${ERP_ENV[@]}" php "$HERE/lib/erp-ops.php" "$ERP" "$@"; }
# Sunucuya ulaşılamıyormuş gibi (kapalı bir porta) ERP işlemi: dev sunucusunu durdurmadan grace davranışı gözlenir.
eops_offline() { env "${ERP_ENV[@]}" "LICENSE_SERVER_URL=http://localhost:9/license" php "$HERE/lib/erp-ops.php" "$ERP" "$@"; }

(cd "$ERP/public" && env "${ERP_ENV[@]}" PHP_CLI_SERVER_WORKERS=4 nohup php -d variables_order=EGPCS -S "localhost:$ERP_PORT" "$ERP/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php" >>"$WORK/erp-http.log" 2>&1 &)
wait_http "http://localhost:$ERP_PORT/install" || { echo "ERP kopyası başlamadı"; exit 3; }
record erp-copy pass "ERP kopyası ayakta (kurulmamış)" "http://localhost:$ERP_PORT; DB=SQLite"

# --- S1: kurulum sihirbazı + aktivasyon + alan adı kilidi --------------------------------------------------------
echo "== S1 Kurulum sihirbazı ve aktivasyon"
ADMIN_PASS="Aa1!$(openssl rand -hex 10)"
WZ="$(ERP_BASE_URL="http://localhost:$ERP_PORT" ERP_TOKEN_FILE="$ERP/storage/app/install.token" WZ_DRIVER=sqlite WZ_DB_NAME=erp-live.sqlite \
  WZ_KEY_FILE="$KEY_FILE" WZ_ADMIN_EMAIL="admin@example.test" WZ_ADMIN_PASS="$ADMIN_PASS" OUT_DIR="$RESULTS_DIR" PW_MODULE_DIR="$PW_DIR" node "$HERE/lib/wizard.mjs" 2>&1 | tail -1)"
echo "$WZ" | mask > "$RESULTS_DIR/s1-wizard.json"
if [ "$(jq -r '.ok // false' <<<"$WZ" 2>/dev/null)" = true ]; then
  record S1a pass "Sihirbaz: lisans adımı anahtarı kabul etti, kurulum tamamlandı" "adımlar: $(jq -r '.steps|join(">")' <<<"$WZ")"
else
  record S1a fail "Sihirbaz tamamlanamadı" "$(jq -r '.error // "?"' <<<"$WZ" 2>/dev/null) | adımlar: $(jq -r '.steps|join(">")' <<<"$WZ" 2>/dev/null)"; FAILED=1
fi
S1="$(eops state)"; D="$(dops dump "$LIC")"
expect_eq S1b "ERP lisans durumu = active (önbellek)" active "$(jq -r .cache.status <<<"$S1")"
expect_eq S1c "ERP açık modüller = lisans yetkileri (production,hr)" "hr,production" "$(jq -r '.entitled|sort|join(",")' <<<"$S1")"
expect_eq S1d "Sunucuda 1 aktif bağ, alan adı localhost" "localhost:active:1" "$(jq -r '.activations[0]|"\(.domain):\(.status):\(.count)"' <<<"$D")"
M="$(eops activate 127.0.0.1 --key-file="$KEY_FILE")"
expect_eq S1e "İkinci alan adı: domain_mismatch" domain_mismatch "$(jq -r .result <<<"$M")"
expect_eq S1f "Yanlış alan adı çalışan lisansı bozmadı (önbellek active)" active "$(jq -r .cache.status <<<"$M")"
dops reset-binding "$LIC" >/dev/null
record S1g info "Bağ sıfırlandıktan sonra ERP günlük kontrolü (gözlem)" "check=$(eops check | jq -r .result)"
expect_eq S1h "Bağ sıfırlandıktan sonra yeniden etkinleştirme: active" active "$(eops activate localhost --key-file="$KEY_FILE" | jq -r .result)"

# --- S2: günlük kontrol, ulaşılamazlık ve grace ---------------------------------------------------------------
echo "== S2 Günlük kontrol ve grace"
expect_eq S2a "Günlük kontrol: active, yetkiler korunur" "active:hr,production" "$(eops check | jq -r '"\(.result):\(.entitled|sort|join(","))"')"
eops_offline check >/dev/null
expect_eq S2b "Sunucuya ulaşılamıyor: son iyi cevapla çalışır (modüller açık)" "hr,production" "$(eops state | jq -r '.entitled|sort|join(",")')"
eops time-forward 3 >/dev/null
expect_eq S2c "3 gün sonra (grace 7 gün içinde) modüller açık" "hr,production" "$(eops_offline check | jq -r '.entitled|sort|join(",")')"
eops time-forward 6 >/dev/null
G="$(eops_offline check)"
expect_eq S2d "9 gün sonra (grace aşıldı) modüller kapalı, çekirdek açık" "[]:core-open" "$(jq -c '.entitled' <<<"$G"):$([ "$(eops state | jq -r .license_rows)" = 1 ] && echo core-open)"
expect_eq S2e "Sunucu erişilebilir olunca kontrol active ve modüller geri" "active:hr,production" "$(eops check | jq -r '"\(.result):\(.entitled|sort|join(","))"')"

# --- S3: modül satın alma isteği + askıya alma -----------------------------------------------------------------
echo "== S3 Modül isteği ve askıya alma"
RM="$(eops request-module accounting 2>"$WORK/request-module.err" || echo '{"url_host":"error"}')"
record S3a info "Kilitli modülde \"Satın Al\": module/request cevabı (gözlem; sunucuda satın alma adresi ayarlıysa imzalı https adresi gelir)" "host=$(jq -r .url_host <<<"$RM" 2>/dev/null) $(mask < "$WORK/request-module.err" | tail -1)"
dops suspend "$LIC" >/dev/null
C="$(eops check)"
expect_eq S3b "Askıya alınınca ERP: suspended, modüller hemen kapalı" "suspended:[]" "$(jq -r .result <<<"$C"):$(jq -c .entitled <<<"$C")"
dops reactivate "$LIC" >/dev/null
expect_eq S3c "Yeniden etkinleştirme: active ve modüller geri" "active:hr,production" "$(eops check | jq -r '"\(.result):\(.entitled|sort|join(","))"')"

# --- S4: imzalı güncelleme paketi -------------------------------------------------------------------------------
echo "== S4 Güncelleme"
expect_eq S4a "Yayımlı sürüm yokken güncelleme önerilmez" null "$(eops latest-version | jq -r .latest)"
HASH0="$(tree_hash "$ERP")"
"$HERE/lib/build-package.sh" bad-late 9.9.7 "$WORK/pkg-bad.zip" "$ERP"
if publish_release 9.9.7 "$WORK/pkg-bad.zip"; then
  eart update:run >"$WORK/update-bad.log" 2>&1; CODE=$?
  expect_eq S4b "Bozuk paket (geç aşamada çöker): update:run başarısız" 1 "$CODE"
  expect_eq S4c "Bozuk paket: dosya ağacı öncesi=sonrası (tam geri dönüş)" "$HASH0" "$(tree_hash "$ERP")"
  sart licensing:releases:withdraw 9.9.7 --reason=erp-live-dev >/dev/null 2>&1
else
  record S4b fail "Sunucu sentetik paketi içe aktaramadı" "$(mask < "$WORK/rel-9.9.7.log" | tail -2 | tr '\n' ' ')"; FAILED=1
fi

"$HERE/lib/build-package.sh" good 9.9.8 "$WORK/pkg-tamper.zip" "$ERP"
if publish_release 9.9.8 "$WORK/pkg-tamper.zip"; then
  PKG_FILE="$(cd "$ROOT" && php -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $r=App\Models\LicenseRelease::where("version","9.9.8")->first(); echo Illuminate\Support\Facades\Storage::disk("releases")->path($r->package_path);' 2>/dev/null)"
  # Yayımlanmış paketin bir baytı diskte değiştirilir (boyut aynı kalır).
  printf 'X' | dd of="$PKG_FILE" bs=1 seek=200 conv=notrunc 2>/dev/null
  HASH1="$(tree_hash "$ERP")"
  eart update:run >"$WORK/update-tamper.log" 2>&1; CODE=$?
  expect_eq S4d "Bayt bozulmuş paket: update:run reddeder" 1 "$CODE"
  expect_eq S4e "Bayt bozulmuş paket: hiçbir dosya değişmedi" "$HASH1" "$(tree_hash "$ERP")"
  sart licensing:releases:withdraw 9.9.8 --reason=erp-live-dev >/dev/null 2>&1
else
  record S4d fail "Sunucu paketi içe aktaramadı" "$(mask < "$WORK/rel-9.9.8.log" | tail -2 | tr '\n' ' ')"; FAILED=1
fi

"$HERE/lib/build-package.sh" good 9.9.9 "$WORK/pkg-good.zip" "$ERP"
ENV_HASH="$(shasum "$ERP/.env" | cut -d' ' -f1)"
if publish_release 9.9.9 "$WORK/pkg-good.zip"; then
  expect_eq S4f "update-check: güncelleme önerisi 9.9.9 (imzalı cevap doğrulandı)" 9.9.9 "$(eops latest-version | jq -r .latest)"
  eart update:run >"$WORK/update-good.log" 2>&1; CODE=$?
  expect_eq S4g "update-download + uygulama (iyi paket): update:run başarılı" 0 "$CODE"
  expect_eq S4h "Sürüm 9.9.9, işaret dosyası geldi, .env korundu, yeni tablo migrate edildi" "9.9.9:yes:same:1" \
    "$(grep -o "'current' => '[0-9.]*'" "$ERP/config/version.php" | grep -o '[0-9.]*' | tr -d '\n'):$([ -f "$ERP/public/erp-live-marker.txt" ] && echo yes):$([ "$(shasum "$ERP/.env" | cut -d' ' -f1)" = "$ENV_HASH" ] && echo same):$(cd "$ERP" && env "${ERP_ENV[@]}" php -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo (int) Illuminate\Support\Facades\Schema::hasTable("erp_live_markers");' 2>/dev/null)"
  expect_eq S4i "Güncelleme sonrası uygulama ayakta (/up 200) ve yedek alındı" "200:yes" "$(curl -s -o /dev/null -w '%{http_code}' --max-time 20 "http://localhost:$ERP_PORT/up"):$([ -n "$(find "$ERP/storage/app/backups" -type f 2>/dev/null | head -1)" ] && echo yes)"
  expect_eq S4j "Güncellemeden sonra yeni öneri yok" null "$(eops latest-version | jq -r .latest)"
else
  record S4f fail "Sunucu iyi paketi içe aktaramadı" "$(mask < "$WORK/rel-9.9.9.log" | tail -2 | tr '\n' ' ')"; FAILED=1
fi

# --- 4. ERP orijinali etkilenmedi ------------------------------------------------------------------------------------
echo "== Bütünlük"
CHANGED="$(find "$ERP_SRC" \( -path "$ERP_SRC/node_modules" -o -path "$ERP_SRC/vendor" \) -prune -o -type f -newer "$WORK/.start-marker" -print 2>/dev/null | head -5)"
expect_eq INT1 "ERP orijinalinde koşu başlangıcından sonra değişen dosya yok" "" "$CHANGED"

# --- Özet ---------------------------------------------------------------------------------------------------------
jq -s --arg run "$RUN_ID" --arg server "$SERVER_BASE" \
  '{run:$run, server:$server, passed:(map(select(.status=="pass"))|length), failed:(map(select(.status=="fail"))|length), results:.}' \
  "$RESULTS_DIR/results.jsonl" > "$RESULTS_DIR/summary.json"
{
  echo "# ERP canlı doğrulama (geliştirme sunucusu kipi): $RUN_ID"; echo
  echo "| Kimlik | Durum | Başlık | Kanıt |"; echo "|---|---|---|---|"
  jq -r '.results[]|"| \(.id) | \(.status) | \(.title) | \(.evidence|gsub("\\|";"/")) |"' "$RESULTS_DIR/summary.json"
} > "$RESULTS_DIR/summary.md"
for f in update-bad update-tamper update-good rel-9.9.9 request-module; do [ -f "$WORK/$f.log" ] && mask < "$WORK/$f.log" | tail -40 > "$RESULTS_DIR/$f.log"; done
echo "== Sonuç: geçen $(jq .passed "$RESULTS_DIR/summary.json"), kalan $(jq .failed "$RESULTS_DIR/summary.json") -> $RESULTS_DIR/summary.md"
[ "$FAILED" = 0 ]
