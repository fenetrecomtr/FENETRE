#!/usr/bin/env bash
# =============================================================================
# Sıfır kesintili dağıtım. Kullanım:
#   deploy.sh PAKET.tar.gz [--first] [--skip-backup]
#
# Paket `php artisan ops:package` ile üretilir (yanında PAKET.tar.gz.sha256 bulunur). Betik hedef sunucuda,
# dağıtım kullanıcısıyla çalışır; paketi `releases/release-YYYYMMDDHHMMSS/` içine açar, hazırlar ve
# `current` sembolik bağını atomik çevirir. Başarısızlıkta canlı sürüm DEĞİŞMEZ ya da otomatik geri alınır.
#
# Sıra: kilit -> özet -> disk -> aç -> bağlar/izinler -> ortam denetimi -> yedek -> (yıkıcı migration: bakım)
#       -> migrate -> önbellekler -> atomik geçiş -> hizmet kancaları -> duman testi -> (başarısızsa geri al)
#       -> bakımı kapat -> kayıt -> eski sürümleri buda.
# Veritabanı otomatik geri alınmaz; şema geriye uyumlu ilerler (kolon ekleme önce, kaldırma iki sürüm sonra).
# =============================================================================
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=common.sh
. "$SCRIPT_DIR/common.sh"

PACKAGE="" FIRST=0 SKIP_BACKUP=0
for arg in "$@"; do
    case "$arg" in
        --first) FIRST=1 ;;
        --skip-backup) SKIP_BACKUP=1 ;;
        -*) die "Bilinmeyen seçenek: $arg" ;;
        *) PACKAGE="$arg" ;;
    esac
done
[ -n "$PACKAGE" ] && [ -f "$PACKAGE" ] || die "Kullanım: deploy.sh PAKET.tar.gz [--first] [--skip-backup]"
PACKAGE="$(cd "$(dirname "$PACKAGE")" && pwd)/$(basename "$PACKAGE")"

load_config
mkdir -p "$RELEASES_DIR" "$SHARED_DIR"

# Gövde bir işlevdir ve `tee` ile günlüğe borulanır: boru bitmeden betik çıkmaz (günlük kuyruğu kaybolmaz),
# `pipefail` sayesinde işlevin çıkış kodu korunur.
main() {
    verify_checksum "$PACKAGE"

    # Disk alanı (KB cinsinden boş alan).
    free_kb="$(df -Pk "$DEPLOY_ROOT" | awk 'NR==2 {print $4}')"
    [ "$free_kb" -ge $((MIN_FREE_GB * 1024 * 1024)) ] || die "Yetersiz disk alanı (en az ${MIN_FREE_GB} GB gerekir)."

    [ -f "$SHARED_DIR/.env" ] || die "$SHARED_DIR/.env yok: deploy/env.production.example şablonundan oluşturun."

    # RELEASE_STAMP yalnız prova/test içindir (aynı saniyede art arda dağıtım).
    RELEASE="release-${RELEASE_STAMP:-$(date +%Y%m%d%H%M%S)}"
    RELEASE_DIR="$RELEASES_DIR/$RELEASE"
    [ ! -e "$RELEASE_DIR" ] || die "Sürüm dizini zaten var: $RELEASE"
    PREVIOUS="$(current_release)"
    MAINTENANCE=0
    log "Dağıtım başlıyor: $RELEASE (önceki: ${PREVIOUS:-yok})"

    # Başarısız dağıtımda: kayıt, bakımı kapat, yarım sürümü kenara al.
    fail() {
        local stage="$1"
        log "Dağıtım BAŞARISIZ ($stage)."
        if [ -d "$RELEASE_DIR" ]; then
            record "$RELEASE_DIR" --status=failed --release="$RELEASE" --failure-stage="$stage" || true
            if [ "$MAINTENANCE" = "1" ] && [ -n "$PREVIOUS" ]; then artisan "$RELEASES_DIR/$PREVIOUS" up || true; fi
            mv "$RELEASE_DIR" "$RELEASES_DIR/failed-${RELEASE#release-}"
        fi
        # İlk dağıtımda geri dönülecek sürüm yoktur: var olmayan hedefe işaret eden `current` bağı kaldırılır.
        if [ -z "$PREVIOUS" ] && [ -L "$CURRENT_LINK" ]; then rm -f "$CURRENT_LINK"; fi
        exit 1
    }

    # 1) Paketi aç.
    mkdir -p "$RELEASE_DIR"
    tar -xzf "$PACKAGE" -C "$RELEASE_DIR" || fail extract
    VERSION="$(sed -n 's/.*"version": *"\([^"]*\)".*/\1/p' "$RELEASE_DIR/.release-manifest.json" 2>/dev/null | head -n1)"
    GIT_SHA="$(sed -n 's/.*"git_sha": *"\([0-9a-f]\{40\}\)".*/\1/p' "$RELEASE_DIR/.release-manifest.json" 2>/dev/null | head -n1)"
    PACKAGE_SHA="$(awk '{print $1}' "$PACKAGE.sha256")"

    # 2) Ortak bağlar: .env ve storage sürümler arasında kalıcıdır.
    rm -rf "$RELEASE_DIR/storage"
    ln -s "$SHARED_DIR/.env" "$RELEASE_DIR/.env"
    ln -s "$SHARED_DIR/storage" "$RELEASE_DIR/storage"
    mkdir -p "$SHARED_DIR/storage/app/public" "$SHARED_DIR/storage/framework/cache/data" \
             "$SHARED_DIR/storage/framework/sessions" "$SHARED_DIR/storage/framework/views" "$SHARED_DIR/storage/logs" \
             "$RELEASE_DIR/bootstrap/cache"
    rm -rf "$RELEASE_DIR/public/storage"
    ln -s "$SHARED_DIR/storage/app/public" "$RELEASE_DIR/public/storage"
    # Sahiplik/izin: kod okunur (0755/0644); yazılabilir alan yalnız shared/storage ve bootstrap/cache.
    find "$RELEASE_DIR" -path "$RELEASE_DIR/storage" -prune -o -type d -exec chmod 755 {} + 2>/dev/null || true
    find "$RELEASE_DIR" -path "$RELEASE_DIR/storage" -prune -o -type f -exec chmod 644 {} + 2>/dev/null || true
    chmod 775 "$RELEASE_DIR/bootstrap/cache" "$SHARED_DIR/storage" 2>/dev/null || true
    chmod 640 "$SHARED_DIR/.env"

    record "$RELEASE_DIR" --status=started --release="$RELEASE" --release-version="${VERSION:-unknown}" ${GIT_SHA:+--sha="$GIT_SHA"} --package-sha256="$PACKAGE_SHA"

    # 3) Üretim ortam denetimi (sır DEĞERİ yazdırılmaz).
    artisan "$RELEASE_DIR" ops:env:check --env-file="$SHARED_DIR/.env" --root="$DEPLOY_ROOT" --release-dir="$RELEASE_DIR" --extensions ${ENV_CHECK_ARGS:-} || fail preflight

    # 4) Dağıtım öncesi veritabanı yedeği (ilk kurulumda atlanır). Yedek ÖNCEKİ (canlı) sürümün koduyla alınır:
    #    yeni kod henüz uygulanmamış şemaya karşı çalışmaz; güvenlik ağı değişikliğin olduğu sürümde çökmez.
    if [ "$FIRST" = "0" ] && [ "$SKIP_BACKUP" = "0" ]; then
        # Canlı sürüm yoksa (bağ henüz kurulmamış) yedek yeni sürümün koduyla alınır.
        BACKUP_CODE_DIR="$CURRENT_LINK"
        [ -e "$CURRENT_LINK/artisan" ] || BACKUP_CODE_DIR="$RELEASE_DIR"
        if artisan "$BACKUP_CODE_DIR" list --raw | grep -q '^ops:backup '; then
            artisan "$BACKUP_CODE_DIR" ops:backup --type=database --trigger=predeploy || fail backup
        else
            log "ops:backup komutu yok; yedek alınamadı. Bilinçli atlamak için --skip-backup kullanın."
            fail backup
        fi
    fi

    # 5) Yıkıcı migration işareti (Drop*/Remove* adı ya da @destructive yorumu) yeni geliyorsa bakım modu.
    if [ -n "$PREVIOUS" ] && [ -d "$RELEASES_DIR/$PREVIOUS/database/migrations" ]; then
        new_migrations="$(diff <(ls "$RELEASES_DIR/$PREVIOUS/database/migrations") <(ls "$RELEASE_DIR/database/migrations") | sed -n 's/^> //p' || true)"
        if [ -n "$new_migrations" ]; then
            destructive=0
            while IFS= read -r migration; do
                if printf '%s' "$migration" | grep -qiE '_(drop|remove)_' || grep -q '@destructive' "$RELEASE_DIR/database/migrations/$migration"; then destructive=1; fi
            done <<< "$new_migrations"
            if [ "$destructive" = "1" ]; then
                log "Yıkıcı migration var: bakım modu açılıyor."
                artisan "$RELEASES_DIR/$PREVIOUS" down --retry=60 || fail maintenance
                MAINTENANCE=1
            fi
        fi
    fi

    # 6) Migration (yeni sürüm dizininden; geri alma komutu üretimde KULLANILMAZ).
    artisan "$RELEASE_DIR" migrate --force || fail migrate
    # İlk kurulum: sistem verisi (sistem sayfaları, menü, vergi oranları, destek varsayılanları, bildirim kuralları)
    # ve ilk yönetici hesabı. Tohumlayıcılar tekrar çalıştırılabilirdir (idempotent).
    if [ "$FIRST" = "1" ]; then
        artisan "$RELEASE_DIR" db:seed --class='Database\Seeders\SystemDataSeeder' --force || fail seed
        artisan "$RELEASE_DIR" db:seed --class='Database\Seeders\AdminUserSeeder' --force || fail seed
    fi

    # Nginx'in uygulama düştüğünde sunduğu statik hata sayfası (yeni sürümün dil dosyalarıyla üretilir).
    artisan "$RELEASE_DIR" ops:errors:build || fail errorpages

    # 7) Önbellekler (yeni sürüm dizininde).
    for command in config:cache route:cache view:cache event:cache icons:cache filament:cache-components; do
        artisan "$RELEASE_DIR" "$command" || fail cache
    done

    # 8) Atomik geçiş + hizmet kancaları.
    switch_current "$RELEASE"
    log "current -> $RELEASE"
    run_hooks || log "UYARI: bir hizmet kancası başarısız oldu."

    # Bakım penceresi yalnız migrasyonu kapsar: duman testi bakım sayfasını değil gerçek uygulamayı sınamalı.
    if [ "$MAINTENANCE" = "1" ]; then
        artisan "$RELEASE_DIR" up || log "UYARI: bakım modu kapatılamadı."
        MAINTENANCE=0
    fi

    # 9) Duman testi; başarısızsa otomatik geri alma.
    # İlk kurulumda anahtar üretimi, zamanlayıcı ve ilk yedek duman testinden SONRA yapılır: yalnız canlılık sınanır.
    [ "$FIRST" = "1" ] && export SMOKE_LIVENESS_ONLY=1
    if ! smoke_test; then
        if [ -n "$PREVIOUS" ] && [ -d "$RELEASES_DIR/$PREVIOUS" ]; then
            log "Duman testi başarısız: $PREVIOUS sürümüne dönülüyor."
            switch_current "$PREVIOUS"
            run_hooks || true
        fi
        fail smoke
    fi

    # Genel site sayfa önbelleği: önceki sürümün girdileri boşaltılır ve yeni sürümle ısıtılır (başarısızlık dağıtımı bozmaz).
    warm_page_cache "$RELEASE_DIR"

    # 10) Bitiş: bakımı kapat, kaydet, eski sürümleri buda.
    record "$RELEASE_DIR" --status=succeeded --release="$RELEASE"
    rm -rf "$RELEASES_DIR"/failed-* 2>/dev/null || true
    # shellcheck disable=SC2012
    ls -1d "$RELEASES_DIR"/release-* | sort -r | tail -n +"$((KEEP_RELEASES + 1))" | while IFS= read -r old; do
        [ "$(basename "$old")" = "$(current_release)" ] || rm -rf "$old"
    done
    log "Dağıtım tamam: $RELEASE (${VERSION:-?})"
    if [ "$FIRST" = "1" ]; then
        log "İlk kurulum adımları: lisans imza anahtarı (keys-setup.sh), cron kaydı, ilk yedek (ops:backup), ilk sağlık denetimi (ops:health). Sıra: README.md > İlk Kurulum."
    fi
}

# Kilit ve çıkış tuzağı boru dışında (ana kabukta) kurulur; borudaki alt kabukta EXIT tuzağı güvenilir çalışmaz.
acquire_lock
main 2>&1 | tee -a "$DEPLOY_LOG"
