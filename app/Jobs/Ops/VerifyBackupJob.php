<?php

namespace App\Jobs\Ops;

use App\Models\Ops\BackupRun;
use App\Models\User;
use App\Services\Ops\Backup\BackupException;
use App\Services\Ops\Backup\BackupMessages;
use App\Services\Ops\Backup\BackupStatus;
use App\Services\Ops\Backup\RestoreVerifier;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Panelden istenen geri yükleme doğrulamasını kuyruk işçisinde yapar (`RunBackupJob` ile aynı gerekçeler). Aynı anda
 * tek doğrulama çalışır: zamanlayıcı ya da başka bir yönetici doğrulama yapıyorsa iş bunu bildirir ve veritabanına dokunmaz.
 */
class VerifyBackupJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3600;

    public function __construct(public readonly int $runId, public readonly ?int $actorId)
    {
        $this->onConnection((string) config('ops.backup.queue.connection'));
        $this->onQueue((string) config('ops.backup.queue.name'));
    }

    public function handle(RestoreVerifier $verifier): void
    {
        $actor = $this->actorId === null ? null : User::query()->find($this->actorId);
        $run = BackupRun::query()->find($this->runId);

        if ($run === null) {
            return;
        }

        try {
            $run = $verifier->verify($run);
        } catch (BackupException $exception) {
            $this->tell($actor, false, BackupMessages::forCode($exception->reason));

            return;
        }

        $run->status === BackupStatus::Verified
            ? $this->tell($actor, true, __('ops_panel.backups.verify.done'))
            : $this->tell($actor, false, __('ops_panel.backups.verify.failed', ['reason' => BackupMessages::reason($run)]));
    }

    public function failed(Throwable $exception): void
    {
        $actor = $this->actorId === null ? null : User::query()->find($this->actorId);

        $this->tell($actor, false, __('ops_panel.backups.verify.failed', ['reason' => BackupMessages::forCode('unexpected')]));
    }

    private function tell(?User $actor, bool $success, string $title): void
    {
        if ($actor === null) {
            return;
        }

        ($success ? Notification::make()->success() : Notification::make()->danger())->title($title)->sendToDatabase($actor);
    }
}
