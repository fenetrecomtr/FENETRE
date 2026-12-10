#!/usr/bin/env bash
# =============================================================================
# `deploy` dalını üretir ve GitHub'a gönderir (SSH'siz paylaşımlı hosting / cPanel için).
#
# cPanel → Git Version Control, `deploy` dalını çeker (depo yolu: public_html). `deploy` dalı:
#   main'in birebir kopyası + üretim bağımlılıkları (vendor, --no-dev) + yüklenmiş site görselleri
#   (storage/app/public) + public/storage bağlantısı + Filament varlıkları (public/{js,css,fonts}/filament)
#   + paket manifestleri (bootstrap/cache/{packages,services}.php) + statik 503 hata sayfası (public/errors/503.html).
# Vendor içindeki paket dokümanları (`*.md`, `docs/`) dalda taşınmaz.
# `vendor/` ve görseller `main`'de değildir (.gitignore); yalnız bu dalda `git add -f` ile tutulur.
#
# Kural: `deploy` dalı HİÇBİR ZAMAN yeniden yazılmaz (force-push yok). Her çalıştırma, uzak `deploy`
# ucunun ÜSTÜNE yeni bir commit ekler; aksi halde cPanel "Update from Remote" ayrışma hatası verir.
# Kök `.htaccess` main'de sunucudakiyle aynı kalır (cPanel PHP blokları sunucuda yereldir; çakışmasın).
#
# Yayından önce kalite kapısı (hygiene, lang:check, lint, analyse) koşar; biri düşerse betik durur.
# Kullanım (proje kökünden, main temiz ve GitHub ile aynıyken):  deploy/scripts/publish-deploy-branch.sh
# =============================================================================
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT"

git fetch -q origin
[ "$(git branch --show-current)" = "main" ] || { echo "main dalında olmalısınız." >&2; exit 1; }
[ -z "$(git status --porcelain)" ] || { echo "Çalışma dizini temiz değil: önce commit edin." >&2; exit 1; }
[ "$(git rev-parse main)" = "$(git rev-parse origin/main)" ] || { echo "main GitHub ile aynı değil: önce push edin." >&2; exit 1; }

# Kalite kapısı: mimari/hijyen kuralları, çeviri bütünlüğü, biçim ve statik analiz geçmeden canlıya dal üretilmez.
# (Tam test takımı `composer test` ile ayrıca koşulur; burada hızlı kapılar zorunludur.)
composer hygiene
php artisan lang:check
composer lint
composer analyse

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
# Varlıklar, dalda gidecek üretim vendor'ıyla (derleme kopyası) üretilir; yerel geliştirme vendor'ı kullanılmaz.
(cd "$WORK/build" && php artisan filament:assets --quiet)
for dir in js/filament css/filament fonts/filament; do
  mkdir -p "public/$dir" && rsync -a "$WORK/build/public/$dir/" "public/$dir/"
done
# Paket/servis manifestleri üretim vendor'ıyla eşleşmeli: canlıda SSH olmadığı için `package:discover` çalıştırılamaz,
# dalda taşınmazsa paket eklenince/çıkarılınca eski manifest siteyi çökertir.
for manifest in packages.php services.php; do
  [ -f "$WORK/build/bootstrap/cache/$manifest" ] || { echo "Derleme kopyasında bootstrap/cache/$manifest üretilmedi." >&2; exit 1; }
  cp "$WORK/build/bootstrap/cache/$manifest" "bootstrap/cache/$manifest"
done
# Geliştirme/yönetim dosyaları canlıya gitmez: `.gitattributes` içindeki `export-ignore` girdileri ağaçtan çıkarılır
# (kök .htaccess ve public/build kalır). Glob girdileri (`*.md`, `.DS_Store`) yalnız izlenen dosyalara uygulanır.
while read -r pattern _; do
  git rm -rq --ignore-unmatch -- "${pattern#/}"
done < <(grep -E '[[:space:]]export-ignore$' "$ROOT/.gitattributes")
# Doğrulama: dışlanan hiçbir yol dağıtım ağacında kalmamalı. Ağaca sonradan dosya eklendiği için (`git add -f`) aynı denetim
# `write-tree` öncesinde bir kez daha koşar. Paket lisans metinleri yasal gereklilik olduğu için istisnadır.
assert_no_excluded_paths() {
  local left
  left="$(
    while read -r pattern _; do
      git ls-files -- "${pattern#/}"
    done < <(grep -E '[[:space:]]export-ignore$' "$ROOT/.gitattributes") \
      | { grep -viE '^vendor/.*/(LICENSE|LICENCE|COPYING)[^/]*$' || true; }
  )"
  [ -z "$left" ] || { echo "Dışlanması gereken dosyalar dağıtım ağacında kaldı:" >&2; echo "$left" >&2; exit 1; }
}
assert_no_excluded_paths
# Statik hata sayfası (503): Apache, uygulama çalışmazken `public/.htaccess` içindeki `ErrorDocument` ile bu dosyayı sunar.
# Dosya `.gitignore`'dadır ve her sürümde yeniden üretilir; dalda `git add -f` ile taşınır.
(cd "$WORK/build" && php artisan ops:errors:build --path="$WORK/tree/public/errors" --quiet)
[ -f public/errors/503.html ] || { echo "public/errors/503.html üretilmedi." >&2; exit 1; }
git add -f public/errors/503.html
git add -f vendor bootstrap/cache/packages.php bootstrap/cache/services.php public/storage storage/app/public public/js/filament public/css/filament public/fonts/filament 2>/dev/null
# Üretim vendor'ında yalnız çalışma zamanı dosyaları kalır: paket dokümanları (`*.md`, `docs/`, `doc/`) dağıtım ağacına
# girmez (`config/ops.php` -> `deploy.package_exclude` ile aynı kural). Lisans metinleri yasal gereklilik olduğu için kalır.
PRUNE="$WORK/vendor-prune.txt"
git ls-files -z vendor \
  | { grep -zE '(\.md$|^vendor/[^/]+/[^/]+/docs?/)' || true; } \
  | { grep -zviE '/(LICENSE|LICENCE|COPYING)[^/]*$' || true; } > "$PRUNE"
[ ! -s "$PRUNE" ] || xargs -0 git rm -q --cached -- < "$PRUNE"
assert_no_excluded_paths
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
