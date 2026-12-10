<?php

use App\Services\Ops\Backup\RestoreTargetGuard;
use Illuminate\Support\Facades\File;
use Tests\Support\TestSafety;

/*
| Yedek testleri için ortak yardımcılar. Testler yalnız `*_testing_*` veritabanlarında çalışır; geri yükleme
| doğrulaması da bu ailenin ayrı bir üyesine yapılır, asıl veritabanına hiçbir koşulda dokunulmaz.
*/

/** Yedek dizinini geçici bir klasöre yönlendirir ve doğrulama veritabanını test ailesinden seçer; temizlik için dizini döndürür. */
function useIsolatedBackupDisk(): string
{
    $directory = sys_get_temp_dir().'/ops-backup-test-'.bin2hex(random_bytes(6));
    config([
        'filesystems.disks.backups.root' => $directory,
        'ops.backup.disk' => 'backups',
        'ops.backup.verify_database' => verifyDatabaseName(),
        'ops.backup.encryption_key' => null,
    ]);

    return $directory;
}

/**
 * Doğrulama veritabanı: o anki test veritabanının adına `_restore_check` eklenir (örn. `x_testing_i_restore_check`).
 * Böylece hiçbir test veritabanının adıyla çakışmaz; doğrulama başka bir ajanın/koşunun canlı test veritabanını
 * `DROP` edemez. Veritabanı kullanıcısının yan veritabanı oluşturma yetkisi yoksa (paylaşımlı geliştirme sunucusu),
 * yetkili bir kardeş veritabanı `TEST_BACKUP_VERIFY_DATABASE` ile verilir. Ad, canlı adla eşitse istisna fırlatılır.
 */
function verifyDatabaseName(): string
{
    $live = (string) config('database.connections.'.config('database.default').'.database');
    $name = (string) (getenv('TEST_BACKUP_VERIFY_DATABASE') ?: $live.'_restore_check');

    TestSafety::assertDistinctFromLive($name, $live);

    // Ortamdan gelen ad da, yıkıcı DROP öncesinde üretim geri yükleme korumasından geçer (tek kullanımlık ad + uygulama öneki).
    app(RestoreTargetGuard::class)->assertAllowed($name);

    return $name;
}

/** Geçici yedek dizinini siler. */
function removeBackupDisk(string $directory): void
{
    File::deleteDirectory($directory);
}

/** Geçerli bir 32 baytlık base64 şifreleme anahtarı. */
function backupEncryptionKey(): string
{
    return 'base64:'.base64_encode(random_bytes(SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES));
}

/** `mysqldump` ve `mysql` bu makinede kurulu değilse gerçek-araç testleri atlanır. */
function mysqlToolsAvailable(): bool
{
    foreach (['mysqldump', 'mysql'] as $tool) {
        exec('command -v '.escapeshellarg($tool), $output, $code);

        if ($code !== 0) {
            return false;
        }
    }

    return true;
}
