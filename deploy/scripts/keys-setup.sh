#!/usr/bin/env bash
# =============================================================================
# Lisans imza anahtarı dizini kurulumu (sunucuda bir kez; sürüm dizinlerinin DIŞINDA).
# Kullanım: keys-setup.sh /var/www/site/keys
#
# Prosedür:
#   1) Dizin sürüm dizinlerinin (releases/) ve paketin dışında, dağıtım kullanıcısına özel (0700) oluşturulur.
#      Böylece sürüm budanınca anahtar kaybolmaz, paket/yedek dosyalarına girmez.
#   2) Anahtar çiftleri `php artisan licensing:keys:generate` ile üretilir (`licensing:keys:status` durumu gösterir);
#      özel anahtar dosyaları `{kid}.pem` olarak bu dizine yazılır ve 0600 yapılır.
#   3) Parola kullanılıyorsa parola ayrı bir dosyada (0600) durur; parolanın kendisi hiçbir betiğe/.env'e yazılmaz.
#   4) .env içinde yalnız YOL tutulur: LICENSE_SIGNING_KEYS_DIRECTORY ve LICENSE_SIGNING_PASSPHRASE_FILE.
#   5) Yedek: anahtar dizini veritabanı/dosya yedeğine GİRMEZ; şifreli, ayrı ve çevrimdışı bir ortamda
#      saklanır (anahtar kaybı = tüm müşteri imzalarının geçersizleşmesi). Rotasyon: `licensing:keys:rotate` ile yeni
#      anahtar üretilir, eskisi doğrulama için `licensing:keys:retire` ile emekli edilir; dosya asla silinmez.
#   6) Doğrulama: php artisan ops:env:check (izinler 0700/0600 değilse BAŞARISIZ olur).
# =============================================================================
set -euo pipefail

KEYS_DIR="${1:?Kullanım: keys-setup.sh /mutlak/anahtar/dizini}"
case "$KEYS_DIR" in /*) ;; *) echo "Mutlak yol verin." >&2; exit 1 ;; esac
# Sürüm budamasına (releases/, current bağı) ve yedeğe giren alana (shared/storage) girmemeli.
case "$KEYS_DIR" in
    */releases/*|*/current|*/current/*|*/shared/storage|*/shared/storage/*)
        echo "Anahtar dizini releases/, current/ veya shared/storage altında olamaz." >&2; exit 1 ;;
esac

umask 077
mkdir -p "$KEYS_DIR"
chmod 700 "$KEYS_DIR"
find "$KEYS_DIR" -type f -exec chmod 600 {} +

echo "Anahtar dizini hazır (0700): $KEYS_DIR"
echo ".env içine ekleyin: LICENSE_SIGNING_KEYS_DIRECTORY=$KEYS_DIR"
