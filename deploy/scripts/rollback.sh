#!/usr/bin/env bash
# =============================================================================
# Geri alma. Kullanım: rollback.sh [release-YYYYMMDDHHMMSS]
# Varsayılan hedef: canlı sürümden bir önceki sürüm. Uygulama bozuk olsa bile çalışsın diye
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
acquire_lock

FROM="$(current_release)"
[ -n "$FROM" ] || die "Canlı sürüm belirlenemedi (current bağı yok)."

TARGET="${1:-}"
if [ -z "$TARGET" ]; then
    # Canlıdan eski olan sürümlerin en yenisi.
    TARGET="$(ls -1 "$RELEASES_DIR" | grep -E '^release-[0-9]{14}$' | sort -r | awk -v cur="$FROM" '$0 < cur {print; exit}')"
fi
[ -n "$TARGET" ] || die "Geri dönülecek eski bir sürüm yok."
printf '%s' "$TARGET" | grep -qE '^release-[0-9]{14}$' || die "Geçersiz sürüm adı: $TARGET"
[ "$TARGET" != "$FROM" ] || die "Hedef sürüm zaten canlı."
[ -d "$RELEASES_DIR/$TARGET" ] || die "Hedef sürüm yok: $TARGET"

log "Geri alma: $FROM -> $TARGET"
switch_current "$TARGET"
run_hooks || log "UYARI: bir hizmet kancası başarısız oldu."

if ! smoke_test; then
    log "UYARI: geri almadan sonra duman testi başarısız; elle inceleyin."
    exit 1
fi

# Geri alınan sürüm, bozuk sürümün çizdiği sayfaları sunmasın.
warm_page_cache "$RELEASES_DIR/$TARGET"

record "$RELEASES_DIR/$TARGET" --status=rolled_back --release="$FROM" --notes="Geri alındı: $TARGET"
log "Geri alma tamam: $TARGET canlı."
