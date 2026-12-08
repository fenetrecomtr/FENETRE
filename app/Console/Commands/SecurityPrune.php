<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Saklama süresi dolan giriş denemesi kayıtlarını (`login_attempts`) siler. */
class SecurityPrune extends Command
{
    protected $signature = 'security:prune';

    protected $description = 'Saklama süresi dolan giriş denemesi kayıtlarını siler';

    public function handle(): int
    {
        $deleted = DB::table('login_attempts')
            ->where('created_at', '<', now()->subDays((int) config('security.login_attempts_retention_days')))
            ->delete();

        $this->info($deleted.' giriş denemesi kaydı silindi.');

        return self::SUCCESS;
    }
}
