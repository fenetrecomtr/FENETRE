#!/usr/bin/env bash
# =============================================================================
# `deploy` dalını üretir ve GitHub'a gönderir (SSH'siz paylaşımlı hosting / cPanel için).
#
# cPanel → Git Version Control, `deploy` dalını çeker (depo yolu: public_html). `deploy` dalı:
#   main'in birebir kopyası + üretim bağımlılıkları (vendor, --no-dev) + yüklenmiş site görselleri
#   (storage/app/public) + public/storage bağlantısı + Filament varlıkları (public/{js,css,fonts}/filament).
# `vendor/` ve görseller `main`'de değildir (.gitignore); yalnız bu dalda `git add -f` ile tutulur.
#
# Kural: `deploy` dalı HİÇBİR ZAMAN yeniden yazılmaz (force-push yok). Her çalıştırma, uzak `deploy`
# ucunun ÜSTÜNE yeni bir commit ekler; aksi halde cPanel "Update from Remote" ayrışma hatası verir.
# Kök `.htaccess` main'de sunucudakiyle aynı kalır (cPanel PHP blokları sunucuda yereldir; çakışmasın).
#
# Kullanım (proje kökünden, main temiz ve GitHub ile aynıyken):  deploy/scripts/publish-deploy-branch.sh
# =============================================================================
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT"

git fetch -q origin
[ "$(git branch --show-current)" = "main" ] || { echo "main dalında olmalısınız." >&2; exit 1; }
[ -z "$(git status --porcelain)" ] || { echo "Çalışma dizini temiz değil: önce commit edin." >&2; exit 1; }
[ "$(git rev-parse main)" = "$(git rev-parse origin/main)" ] || { echo "main GitHub ile aynı değil: önce push edin." >&2; exit 1; }

# Ön yüz çıktısı main'de tutulur: derleme çıktısı commit'tekiyle aynı olmalı (değişmişse eski arayüz yayımlanırdı).
npm run build >/dev/null
[ -z "$(git status --porcelain public/build)" ] || { echo "public/build güncel değil: derlenmiş çıktıyı commit edip push edin." >&2; exit 1; }

WORK="$(mktemp -d)"
trap 'git -C "$ROOT" worktree remove --force "$WORK/tree" 2>/dev/null || true; git -C "$ROOT" worktree prune; rm -rf "$WORK"' EXIT

# Üretim bağımlılıkları ayrı bir kopyada kurulur: yerel (geliştirme) vendor/ değişmez.
rsync -a --exclude vendor --exclude node_modules --exclude .git --exclude storage/logs \
  --exclude storage/framework --exclude public/hot --exclude e2e --exclude tests ./ "$WORK/build/"
mkdir -p "$WORK/build/storage/framework/"{cache,sessions,views} "$WORK/build/bootstrap/cache"
(cd "$WORK/build" && composer install --no-dev --optimize-autoloader --no-interaction --quiet)

git worktree add -q --detach "$WORK/tree" main
cd "$WORK/tree"
cp -R "$WORK/build/vendor" ./vendor
ln -s ../storage/app/public public/storage
rsync -a --exclude .gitignore "$ROOT/storage/app/public/" storage/app/public/
# Filament'in yayımlanmış varlıkları (js/css/yazı tipi) .gitignore'dadır; canlıda SSH olmadığı için bu dalda taşınır.
php "$ROOT/artisan" filament:assets --quiet
for dir in js/filament css/filament fonts/filament; do
  mkdir -p "public/$dir" && rsync -a "$ROOT/public/$dir/" "public/$dir/"
done
git add -f vendor public/storage storage/app/public public/js/filament public/css/filament public/fonts/filament 2>/dev/null
TREE="$(git write-tree)"

PARENT=""
if git rev-parse -q --verify origin/deploy >/dev/null; then
  PARENT="origin/deploy"
  if [ "$TREE" = "$(git rev-parse origin/deploy^{tree})" ]; then
    echo "deploy dalı zaten güncel (değişiklik yok)."; exit 0
  fi
fi

MSG="Dağıtım dalı: main $(git -C "$ROOT" rev-parse --short main) + üretim vendor + site görselleri"
NEW="$(git commit-tree "$TREE" ${PARENT:+-p "$PARENT"} -m "$MSG")"
git -C "$ROOT" branch -f deploy "$NEW"
git -C "$ROOT" push origin deploy
echo "deploy dalı gönderildi: $(git -C "$ROOT" rev-parse --short deploy). cPanel: Update from Remote."
