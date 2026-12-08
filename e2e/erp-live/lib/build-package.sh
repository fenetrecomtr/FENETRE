#!/usr/bin/env bash
# Sentetik güncelleme paketi üretir (ERP'nin güncelleyicisi yalnız pakettekileri değiştirir; ağır tam derleme gerekmez).
# Kullanım: build-package.sh <good|bad-late> <sürüm> <çıktı.zip> <ERP kopyası kökü>
set -euo pipefail

variant="$1"; version="$2"; output="$3"; erp="$4"
stage="$(mktemp -d "${TMPDIR:-/tmp}/erp-live-pkg.XXXXXX")"
trap 'rm -rf "$stage"' EXIT

mkdir -p "$stage/config" "$stage/database/migrations" "$stage/public"

# Sürüm numarası: kopyanın kendi dosyasından, yalnız 'current' satırı değişir.
sed "s/'current' => '[0-9.]*'/'current' => '${version}'/" "$erp/config/version.php" > "$stage/config/version.php"
echo "erp-live ${version}" > "$stage/public/erp-live-marker.txt"
echo '{"delete":[]}' > "$stage/update-manifest.json"

cat > "$stage/database/migrations/2099_01_01_000000_create_erp_live_marker_table.php" <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Güncelleme doğrulaması için yeni boş tablo (yalnızca ERP kopyasında, geçici veritabanında çalışır). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erp_live_markers', function (Blueprint $table): void {
            $table->id();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_live_markers');
    }
};
PHP

if [ "$variant" = "bad-late" ]; then
  # Yapılandırma yüklenirken ayrıştırma hatası verir: dosyalar değişmiş ama sağlık/migrate adımı çöker -> tam geri dönüş beklenir.
  printf '<?php\n\nreturn [ this is not valid php ;\n' > "$stage/config/zz-erp-live-broken.php"
fi

rm -f "$output"
(cd "$stage" && zip -qr "$output" .)
