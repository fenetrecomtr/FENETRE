<?php

namespace App\Console\Commands\Site;

use App\Site\Blocks\BlockWindowWatcher;
use Illuminate\Console\Command;

/**
 * `site:sync-block-windows`: görünürlük penceresi açılan ya da kapanan bloklar için sayfa önbelleğini, beslemeyi ve arama
 * dizinini yeniler. Zamanlayıcı her dakika çalıştırır; değişim yoksa hiçbir şey yazmaz.
 */
class SyncBlockWindows extends Command
{
    protected $signature = 'site:sync-block-windows';

    protected $description = 'Görünürlük penceresi değişen bloklar için önbellek ve arama dizinini yeniler';

    public function handle(BlockWindowWatcher $watcher): int
    {
        $watcher->sync();

        return self::SUCCESS;
    }
}
