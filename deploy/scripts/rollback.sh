#!/usr/bin/env bash
# =============================================================================
# Geri alma. Kullanım: rollback.sh [release-YYYYMMDDHHMMSS]
# Varsayılan hedef: canlıdan eski, daha önce geri alınarak terk edilmemiş (`.rolled-back` işaretsiz) en yeni sürüm. Uygulama bozuk olsa bile çalışsın diye
# `current` geçişi PHP'den bağımsızdır; kayıt ve `queue:restart` hedef (bilinen sağlam) sürümden yapılır.
# Veritabanı geri alınmaz (veri kaybı riski): şema geriye uyumludur. Gerekirse felaket kurtarma
# prosedürüyle dağıtım öncesi yedek elle yüklenir.
# =============================================================================
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=common.sh
. "$SCRIPT_DIR/common.sh"

load_config
mkdir -p "$SHARED_DIR"

# Geri alınarak terk edilen sürümün dizinine bırakılan işaret: sonraki argümansız geri almada aday sayılmaz.
ABANDONED_MARK=".rolled-back"

# Gövde bir işlevdir ve `tee` ile günlüğe borulanır (deploy.sh ile aynı kalıp); `pipefail` çıkış kodunu korur.
main() {
    FROM="$(current_release)"
    [ -n "$FROM" ] || die "Canlı sürüm belirlenemedi (current bağı yok)."

    TARGET="${1:-}"
    if [ -z "$TARGET" ]; then
        # Canlıdan eski olan, daha önce geri alınmamış sürümlerin en yenisi.
        local candidate
        for candidate in $(ls -1 "$RELEASES_DIR" | grep -E '^release-[0-9]{14}$' | sort -r); do
            [ "$candidate" \< "$FROM" ] || continue
            [ ! -e "$RELEASES_DIR/$candidate/$ABANDONED_MARK" ] || continue
            TARGET="$candidate"
            break
        done
    fi
    [ -n "$TARGET" ] || die "Geri dönülecek eski bir sürüm yok."
    printf '%s' "$TARGET" | grep -qE '^release-[0-9]{14}$' || die "Geçersiz sürüm adı: $TARGET"
    [ "$TARGET" != "$FROM" ] || die "Hedef sürüm zaten canlı."
    [ -d "$RELEASES_DIR/$TARGET" ] || die "Hedef sürüm yok: $TARGET"

    log "Geri alma: $FROM -> $TARGET"
    switch_current "$TARGET"
    touch "$RELEASES_DIR/$FROM/$ABANDONED_MARK" 2>/dev/null || log "UYARI: terk edilen sürüm işaretlenemedi ($FROM)."

    # Hedefin yapılandırma önbelleği dağıtım günündeki ortamı taşır; güncel .env ile yeniden üretilir (en iyi çaba).
    artisan "$CURRENT_LINK" config:cache >/dev/null 2>&1 || log "UYARI: hedef sürümde yapılandırma önbelleği yenilenemedi."
    run_hooks || log "UYARI: bir hizmet kancası başarısız oldu."

    if ! smoke_test; then
        log "UYARI: geri almadan sonra duman testi başarısız; elle inceleyin."
        record "$RELEASES_DIR/$TARGET" --status=rolled_back --release="$FROM" --notes="Geri alındı: $TARGET (duman testi başarısız)"
        exit 1
    fi

    # Geri alınan sürüm, bozuk sürümün çizdiği sayfaları sunmasın.
    warm_page_cache "$RELEASES_DIR/$TARGET"

    record "$RELEASES_DIR/$TARGET" --status=rolled_back --release="$FROM" --notes="Geri alındı: $TARGET"
    log "Geri alma tamam: $TARGET canlı."
}

# Kilit ana kabukta alınır (boru içindeki alt kabukta EXIT tuzağı güvenilir değildir).
acquire_lock
main "$@" 2>&1 | tee -a "$DEPLOY_LOG"
