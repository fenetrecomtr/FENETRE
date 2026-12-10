<?php

namespace App\Console\Commands\Ops;

use App\Services\Ops\Backup\BackupException;
use App\Services\Ops\Backup\BackupMessages;
use App\Services\Ops\Backup\BackupRetentionService;
use Illuminate\Console\Command;

/** Saklama süresini aşan yedek dosyalarını siler (kayıt `pruned` olur, satır kalır). */
class BackupPruneCommand extends Command
{
    protected $signature = 'ops:backup:prune {--dry-run : Silmeden yalnız silinecekleri listeler}';

    protected $description = 'Günlük/haftalık/aylık saklama politikasına göre eski yedekleri temizler';

    public function handle(BackupRetentionService $retention): int
    {
        try {
            $pruned = $retention->prune((bool) $this->option('dry-run'));
        } catch (BackupException $exception) {
            // Doğrulama sürüyor: dosyalar altından silinmez, budama bir sonraki çalıştırmada yapılır.
            $this->error(BackupMessages::forCode($exception->reason));

            return self::FAILURE;
        }

        foreach ($pruned as $run) {
            $this->line(($this->option('dry-run') ? '[dry-run] ' : '').$run->file_name);
        }

        $this->info(trans_choice('ops_panel.backups.cli.pruned', $pruned->count()));

        return self::SUCCESS;
    }
}
