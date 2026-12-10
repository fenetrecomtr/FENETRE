<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Saklama süresi dolan giriş denemesi kayıtlarını (`login_attempts`) siler. Yanlış yapılandırmanın (0, negatif ya da
 * sayısal olmayan değer) tüm kayıtları silmesini önlemek için asgari bir saklama süresi uygulanır.
 */
class SecurityPrune extends Command
{
    /** Kilitleme sayım penceresinden kısa saklamayı engelleyen asgari gün sayısı. */
    private const MINIMUM_RETENTION_DAYS = 7;

    /** Tek seferde silinen satır sayısı (uzun kilit tutmamak için). */
    private const BATCH_SIZE = 1000;

    protected $signature = 'security:prune';

    protected $description = 'Saklama süresi dolan giriş denemesi kayıtlarını siler';

    public function handle(): int
    {
        $days = (int) config('security.login_attempts_retention_days');

        if ($days < self::MINIMUM_RETENTION_DAYS) {
            $this->error(__('console.login_attempts_retention_too_short', ['days' => self::MINIMUM_RETENTION_DAYS]));

            return self::FAILURE;
        }

        $cutoff = now()->subDays($days);
        $deleted = 0;

        do {
            $batch = DB::table('login_attempts')->where('created_at', '<', $cutoff)->limit(self::BATCH_SIZE)->delete();
            $deleted += $batch;
        } while ($batch === self::BATCH_SIZE);

        $this->info(trans_choice('console.login_attempts_pruned', $deleted));

        return self::SUCCESS;
    }
}
