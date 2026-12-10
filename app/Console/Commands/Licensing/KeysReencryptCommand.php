<?php

namespace App\Console\Commands\Licensing;

use App\Services\Licensing\LicenseKeyGenerator;
use App\Support\Security\EncryptedColumns;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * `APP_KEY` döndürülünce uygulama anahtarıyla şifrelenen TÜM sütunları (`EncryptedColumns` kataloğu: lisans anahtarları,
 * MFA sırları, posta kutusu parolaları, form kayıtları, webhook sırları vb.) YENİ anahtarla yeniden şifreler.
 *
 * Sıra: eski anahtarı `APP_PREVIOUS_KEYS` içine koyun, yeni `APP_KEY`'i yazın, bu komutu çalıştırın; tamamı başarıyla
 * bitmeden `APP_PREVIOUS_KEYS` değerini KALDIRMAYIN. Komut her kaydı (silinmişler dahil) eski/yeni anahtarla çözer;
 * lisans anahtarında çözülen değerin özetini `key_hash` ile de karşılaştırır ve yalnız tutarlıysa yeniden yazar.
 * Çözülemeyen ya da özeti tutmayan değer DEĞİŞTİRİLMEZ ve hata olarak raporlanır. Komut idempotenttir; değerler
 * ekrana/günlüğe yazılmaz.
 */
final class KeysReencryptCommand extends Command
{
    protected $signature = 'licensing:keys:reencrypt {--dry-run : Yazmadan yalnız çözülebilirliği ve özet tutarlılığını denetler}';

    protected $description = 'APP_KEY döndürüldükten sonra lisans anahtarlarını yeni anahtarla yeniden şifreler';

    /** Lisans anahtarı sütunu: çözülen değer ayrıca saklanan özetle doğrulanır. */
    private const LICENSE_TABLE = 'licenses';

    private const LICENSE_COLUMN = 'key';

    public function handle(LicenseKeyGenerator $keys): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $rewritten = 0;
        $failed = 0;
        $skipped = 0;

        foreach (EncryptedColumns::map() as $table => $definition) {
            foreach ($definition['columns'] as $column) {
                DB::table($table)->whereNotNull($column)->chunkById(100, function ($rows) use ($table, $column, $definition, $keys, $dryRun, &$rewritten, &$failed, &$skipped): void {
                    foreach ($rows as $row) {
                        $outcome = $this->reencrypt($table, $column, $definition['key'], $row, $keys, $dryRun);

                        match ($outcome) {
                            'rewritten' => $rewritten++,
                            'skipped' => $skipped++,
                            default => $failed++,
                        };
                    }
                }, $definition['key']);
            }
        }

        $this->info(trans_choice($dryRun ? 'license.reencrypt.checked' : 'license.reencrypt.done', $rewritten));

        if ($skipped > 0) {
            $this->warn(trans_choice('license.reencrypt.skipped', $skipped));
        }

        if ($failed > 0) {
            $this->error(trans_choice('license.reencrypt.failed', $failed));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Tek değeri çözer ve yeni anahtarla yazar.
     *
     * @return 'rewritten'|'skipped'|'failed'
     */
    private function reencrypt(string $table, string $column, string $keyColumn, object $row, LicenseKeyGenerator $keys, bool $dryRun): string
    {
        $stored = (string) $row->{$column};

        try {
            $plain = Crypt::decryptString($stored);
        } catch (DecryptException) {
            return 'failed';
        }

        if ($table === self::LICENSE_TABLE && $column === self::LICENSE_COLUMN && ! hash_equals((string) data_get($row, 'key_hash'), $keys->hash($plain))) {
            return 'failed';
        }

        if ($dryRun) {
            return 'rewritten';
        }

        // Güncelleme okunan duruma koşulludur: eşzamanlı değişiklik (ör. `rotateKey`) ezilmez, satır atlanır.
        $updated = DB::table($table)->where($keyColumn, $row->{$keyColumn})->where($column, $stored)->update([$column => Crypt::encryptString($plain)]);

        return $updated === 0 ? 'skipped' : 'rewritten';
    }
}
