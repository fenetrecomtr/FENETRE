<?php

namespace App\Console\Commands\Ops;

use App\Models\Ops\BackupRun;
use App\Services\Ops\Backup\BackupException;
use App\Services\Ops\Backup\BackupMessages;
use App\Services\Ops\Backup\BackupStatus;
use App\Services\Ops\Backup\BackupType;
use App\Services\Ops\Backup\RestoreVerifier;
use Illuminate\Console\Command;

/**
 * Bir yedeği geçici (üretimden ayrı) veritabanına geri yükleyerek doğrular. Yedek kimliği verilmezse en son
 * veritabanı yedeği doğrulanır.
 */
class BackupVerifyCommand extends Command
{
    protected $signature = 'ops:backup:verify {backup? : Yedek kimliği (ULID); boşsa en son veritabanı yedeği}';

    protected $description = 'Yedeği boş bir doğrulama veritabanına geri yükleyip sağlama toplamı ve sayımlarla doğrular';

    public function handle(RestoreVerifier $verifier): int
    {
        $run = $this->resolve();

        if ($run === null) {
            $this->error(__('ops_panel.backups.cli.not_found'));

            return self::FAILURE;
        }

        try {
            $run = $verifier->verify($run);
        } catch (BackupException $exception) {
            $this->error(BackupMessages::forCode($exception->reason));

            return self::FAILURE;
        }

        if ($run->status === BackupStatus::Verified) {
            $this->info(__('ops_panel.backups.cli.verified', ['file' => $run->file_name]));

            return self::SUCCESS;
        }

        $this->error(__('ops_panel.backups.cli.verify_failed', ['file' => $run->file_name, 'reason' => BackupMessages::reason($run)]));

        return self::FAILURE;
    }

    private function resolve(): ?BackupRun
    {
        $id = $this->argument('backup');

        if (is_string($id) && $id !== '') {
            return BackupRun::query()->where('public_id', $id)->first();
        }

        return BackupRun::query()
            ->where('type', BackupType::Database)
            ->whereIn('status', [BackupStatus::Succeeded, BackupStatus::Verified, BackupStatus::VerifyFailed])
            ->latest('started_at')
            ->latest('id')
            ->first();
    }
}
