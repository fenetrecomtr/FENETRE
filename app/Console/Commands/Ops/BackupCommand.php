<?php

namespace App\Console\Commands\Ops;

use App\Models\Ops\BackupRun;
use App\Services\Ops\Backup\BackupException;
use App\Services\Ops\Backup\BackupMessages;
use App\Services\Ops\Backup\BackupService;
use App\Services\Ops\Backup\BackupStatus;
use App\Services\Ops\Backup\BackupTrigger;
use App\Services\Ops\Backup\BackupType;
use Illuminate\Console\Command;
use Illuminate\Support\Number;

/** Yedek alır: veritabanı, dosyalar veya ikisi (`full`). Tek seferde tek yedek çalışır (kilit). */
class BackupCommand extends Command
{
    protected $signature = 'ops:backup
        {--type=database : database, files veya full (ikisi ayrı kayıt olarak alınır)}
        {--trigger=manual : manual, schedule veya predeploy}';

    protected $description = 'Veritabanı ve/veya dosya yedeği alır (sağlama toplamı + manifest ile)';

    public function handle(BackupService $backups): int
    {
        $trigger = BackupTrigger::tryFrom((string) $this->option('trigger'));
        $type = (string) $this->option('type');

        if ($trigger === null || ($type !== 'full' && BackupType::tryFrom($type) === null)) {
            $this->error(__('ops_panel.backups.cli.invalid_option'));

            return self::INVALID;
        }

        try {
            $runs = $type === 'full' ? $backups->runAll($trigger) : [$backups->run(BackupType::from($type), $trigger)];
        } catch (BackupException $exception) {
            $this->error(BackupMessages::forCode($exception->reason));

            return self::FAILURE;
        }

        foreach ($runs as $run) {
            $this->report($run);
        }

        return collect($runs)->contains(fn (BackupRun $run): bool => $run->status === BackupStatus::Failed) ? self::FAILURE : self::SUCCESS;
    }

    private function report(BackupRun $run): void
    {
        if ($run->status === BackupStatus::Failed) {
            $this->error(__('ops_panel.backups.cli.failed', ['type' => $run->type->getLabel(), 'reason' => BackupMessages::reason($run)]));

            return;
        }

        $this->info(__('ops_panel.backups.cli.created', [
            'type' => $run->type->getLabel(),
            'file' => $run->file_name,
            'size' => Number::fileSize((int) $run->size_bytes),
        ]));
    }
}
