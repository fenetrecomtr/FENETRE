#!/usr/bin/env bash
# =============================================================================
# Dağıtım betikleri için ortak işlevler (deploy.sh ve rollback.sh `source` eder).
# Bağımlılıksız bash: yalnız coreutils, tar, curl ve PHP CLI gerekir.
# =============================================================================

# Hata ayıklama çıktısı ve sırlar: .env değerleri bu betiklerde ASLA yazdırılmaz.

log() { printf '[%s] %s\n' "$(date +%H:%M:%S)" "$*"; }
die() { log "HATA: $*" >&2; exit 1; }

# Ayarları yükler: DEPLOY_CONFIG ortam değişkeni ya da betiğin yanındaki deploy.env.
load_config() {
    local script_dir config
    script_dir="$(cd "$(dirname "${BASH_SOURCE[1]}")" && pwd)"
    config="${DEPLOY_CONFIG:-$script_dir/deploy.env}"
    [ -f "$config" ] && . "$config"

    DEPLOY_ROOT="${DEPLOY_ROOT:?DEPLOY_ROOT tanımlı değil (deploy.env)}"
    PHP_BIN="${PHP_BIN:-php}"
    FPM_SERVICE="${FPM_SERVICE:-}"
    SUPERVISOR_GROUP="${SUPERVISOR_GROUP:-}"
    PRIVILEGE_CMD="${PRIVILEGE_CMD:-}"
    KEEP_RELEASES="${KEEP_RELEASES:-5}"
    MIN_FREE_GB="${MIN_FREE_GB:-2}"
    SKIP_HOOKS="${SKIP_HOOKS:-0}"
    SMOKE_BASE_URL="${SMOKE_BASE_URL:-}"
    # TLS doğrulaması varsayılan olarak AÇIKTIR; yalnız kendinden imzalı yerel sınama için SMOKE_INSECURE=1.
    CURL_TLS=""
    [ "${SMOKE_INSECURE:-0}" = "1" ] && CURL_TLS="-k"

    RELEASES_DIR="$DEPLOY_ROOT/releases"
    SHARED_DIR="$DEPLOY_ROOT/shared"
    CURRENT_LINK="$DEPLOY_ROOT/current"
    LOCK_DIR="$DEPLOY_ROOT/.deploy.lock.d"
    DEPLOY_LOG="$SHARED_DIR/deploy.log"
}

# Eşzamanlı dağıtımı engeller (mkdir atomiktir; flock macOS'ta yoktur).
acquire_lock() {
    mkdir "$LOCK_DIR" 2>/dev/null || die "Başka bir dağıtım/geri alma sürüyor ($LOCK_DIR). Takılı kaldıysa elle silin."
    trap 'rmdir "$LOCK_DIR" 2>/dev/null || true' EXIT
}

# Canlı sürümün dizin adı (yoksa boş).
current_release() {
    [ -L "$CURRENT_LINK" ] && basename "$(readlink "$CURRENT_LINK")" || true
}

# current bağını atomik değiştirir: geçici bağ kurulur, rename ile üzerine yazılır.
switch_current() {
    local release="$1" tmp="$DEPLOY_ROOT/.current.tmp"
    [ -d "$RELEASES_DIR/$release" ] || die "Sürüm dizini yok: $release"
    ln -sfn "releases/$release" "$tmp"
    if mv --version 2>/dev/null | grep -q GNU; then
        mv -Tf "$tmp" "$CURRENT_LINK"
    else
        # GNU olmayan mv (macOS): -h bağı izlemeden değiştirir.
        mv -fh "$tmp" "$CURRENT_LINK"
    fi
}

# artisan komutunu verilen sürüm dizininde çalıştırır.
artisan() {
    local dir="$1"; shift
    ( cd "$dir" && "$PHP_BIN" artisan "$@" )
}

# Sürüm geçişinden sonra PHP-FPM, kuyruk işçileri ve Reverb'i yeniler.
run_hooks() {
    local status=0
    # queue:restart yalnız önbellekteki bir işareti günceller (dış hizmete dokunmaz); her zaman çalışır.
    artisan "$CURRENT_LINK" queue:restart || status=1
    if [ "$SKIP_HOOKS" = "1" ]; then log "Sistem hizmeti kancaları atlandı (SKIP_HOOKS=1)."; return "$status"; fi
    # shellcheck disable=SC2086
    if [ -n "$FPM_SERVICE" ]; then $PRIVILEGE_CMD systemctl reload "$FPM_SERVICE" || status=1; fi
    # shellcheck disable=SC2086
    if [ -n "$SUPERVISOR_GROUP" ]; then $PRIVILEGE_CMD supervisorctl restart "${SUPERVISOR_GROUP}:${SUPERVISOR_GROUP}-reverb" || status=1; fi
    return "$status"
}

# Genel site sayfa önbelleğini boşaltıp verilen sürümle yeniden ısıtır. `--fresh` zorunludur: depo sürümler arasında
# paylaşılır. Başarısızlık dağıtımı/geri almayı bozmaz, uyarı verir.
warm_page_cache() {
    artisan "$1" site:warm --fresh || log "UYARI: sayfa önbelleği boşaltılıp ısıtılamadı."
}

# Dağıtım kaydı: veritabanı erişilemese de dağıtımı bozmaz (uyarı verir).
record() {
    local dir="$1"; shift
    artisan "$dir" ops:deploy:record "$@" >/dev/null 2>&1 || log "UYARI: dağıtım kaydı yazılamadı ($*)."
}

# Duman testi. SMOKE_CMD verilirse yalnız o çalışır (prova/test); aksi halde canlı uç noktalar denetlenir.
smoke_test() {
    if [ -n "${SMOKE_CMD:-}" ]; then sh -c "$SMOKE_CMD"; return; fi

    local base="${SMOKE_BASE_URL:-}"
    if [ -z "$base" ] && [ -f "$SHARED_DIR/.env" ]; then
        base="$(grep -E '^APP_URL=' "$SHARED_DIR/.env" | head -n1 | cut -d= -f2- | tr -d '"')"
    fi
    [ -n "$base" ] || die "Duman testi için SMOKE_BASE_URL ya da APP_URL gerekli."

    # Panel adresi panelden değiştirilebilir; canlı sürümden sorulur (komutu olmayan eski sürümde varsayılan).
    local panel
    panel="$(artisan "$CURRENT_LINK" panel:path --raw 2>/dev/null | tail -n1 || true)"
    printf '%s' "$panel" | grep -qE '^[a-z][a-z0-9-]{2,39}$' || panel="admin"

    local path code headers paths="/up /health / /$panel/login /manifest.webmanifest /robots.txt"
    [ "${SMOKE_LIVENESS_ONLY:-0}" = "1" ] && paths="/up /health /$panel/login"
    for path in $paths; do
        code="$(curl $CURL_TLS -sS -o /dev/null -m 15 -w '%{http_code}' "$base$path" || true)"
        # Kök adres kullanıcının diline yönlendirir (302); diğer uçlar 200 verir.
        case "$path:$code" in
            /:301|/:302|/:307|/:308) ;;
            *:200) ;;
            *) log "Duman testi başarısız: $path -> $code"; return 1 ;;
        esac
    done

    # İlk kurulumda yalnız canlılık sınanır (derin sağlık, operatör adımlarından önce zorunlu olarak "critical" verir).
    [ "${SMOKE_LIVENESS_ONLY:-0}" = "1" ] && return 0

    # Sunucu/PHP sürümünü sızdıran başlıklar olmamalı.
    headers="$(curl $CURL_TLS -sSI -m 15 "$base/" || true)"
    if printf '%s' "$headers" | grep -qiE '^(x-powered-by|server: .*[0-9])'; then
        log "Duman testi başarısız: sürüm bilgisi sızdıran başlık var."; return 1
    fi

    # Derin sağlık ucu: kısa ömürlü imzalı bağlantı yeni sürümden üretilir (sır yazdırılmaz). Bağlantı üretilemez,
    # uca ulaşılamaz ya da genel durum "critical" ise duman testi başarısızdır (sessizce geçmez).
    local signed body
    signed="$(artisan "$CURRENT_LINK" ops:health --signed-url=5 2>/dev/null | tail -n1)"
    case "$signed" in http*) ;; *) log "Duman testi başarısız: imzalı sağlık bağlantısı üretilemedi."; return 1 ;; esac
    body="$(curl $CURL_TLS -sS -m 30 "$signed" || true)"
    case "$body" in
        *'"status"'*) ;;
        *) log "Duman testi başarısız: ayrıntılı sağlık ucu yanıt vermedi."; return 1 ;;
    esac
    # Genel durum JSON'dan okunur (anahtar sırasına bağlı metin eşleştirmesi kırılgandır).
    if printf '%s' "$body" | "$PHP_BIN" -r '$j = json_decode(stream_get_contents(STDIN), true); exit(is_array($j) && ($j["status"] ?? "") === "critical" ? 0 : 1);'; then
        log "Duman testi başarısız: sağlık ucu critical."; return 1
    fi
    return 0
}

# Paket özet dosyasını doğrular (sha256sum yoksa shasum).
verify_checksum() {
    local package="$1" sums="$1.sha256" dir
    [ -f "$sums" ] || die "Özet dosyası yok: $sums"
    dir="$(dirname "$package")"
    if command -v sha256sum >/dev/null 2>&1; then ( cd "$dir" && sha256sum -c "$(basename "$sums")" >/dev/null ) || die "Paket özeti uyuşmuyor."
    else ( cd "$dir" && shasum -a 256 -c "$(basename "$sums")" >/dev/null ) || die "Paket özeti uyuşmuyor."; fi
}
