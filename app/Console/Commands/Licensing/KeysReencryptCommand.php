<?php

namespace App\Console\Commands\Licensing;

use App\Services\Licensing\LicenseKeyGenerator;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * `APP_KEY` döndürülünce lisans anahtarlarını (`licenses.key`, şifreli) YENİ uygulama anahtarıyla yeniden şifreler.
 *
 * Sıra: eski anahtarı `APP_PREVIOUS_KEYS` içine koyun, yeni `APP_KEY`'i yazın, bu komutu çalıştırın. Komut her
 * kaydı (silinmişler dahil) eski/yeni anahtarla çözer, çözülen değerin özetini `key_hash` ile karşılaştırır ve
 * yalnız tutarlıysa yeniden yazar. Çözülemeyen ya da özeti tutmayan kayıt DEĞİŞTİRİLMEZ ve hata olarak raporlanır.
 * Komut idempotenttir; anahtar değerleri ekrana/günlüğe yazılmaz.
 */
final class KeysReencryptCommand extends Command
{
    protected $signature = 'licensing:keys:reencrypt {--dry-run : Yazmadan yalnız çözülebilirliği ve özet tutarlılığını denetler}';

    protected $description = 'APP_KEY döndürüldükten sonra lisans anahtarlarını yeni anahtarla yeniden şifreler';

    public function handle(LicenseKeyGenerator $keys): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $rewritten = 0;
        $failed = 0;

        DB::table('licenses')->orderBy('id')->chunkById(100, function ($rows) use ($keys, $dryRun, &$rewritten, &$failed): void {
            foreach ($rows as $row) {
                try {
                    $plain = Crypt::decryptString((string) $row->key);
                } catch (DecryptException) {
                    $failed++;

                    continue;
                }

                if (! hash_equals((string) $row->key_hash, $keys->hash($plain))) {
                    $failed++;

                    continue;
                }

                if (! $dryRun) {
                    DB::table('licenses')->where('id', $row->id)->update(['key' => Crypt::encryptString($plain)]);
                }

                $rewritten++;
            }
        });

        $this->info(__($dryRun ? 'license.reencrypt.checked' : 'license.reencrypt.done', ['count' => $rewritten]));

        if ($failed > 0) {
            $this->error(__('license.reencrypt.failed', ['count' => $failed]));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
