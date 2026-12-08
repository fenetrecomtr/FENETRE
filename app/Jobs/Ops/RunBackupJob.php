<?php

namespace App\Jobs\Ops;

use App\Models\Ops\BackupRun;
use App\Models\User;
use App\Services\Ops\Backup\BackupException;
use App\Services\Ops\Backup\BackupMessages;
use App\Services\Ops\Backup\BackupService;
use App\Services\Ops\Backup\BackupStatus;
use App\Services\Ops\Backup\BackupTrigger;
use App\Services\Ops\Backup\BackupType;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Panelden istenen yedeği kuyruk işçisinde alır. Web isteğinde `mysqldump`/`tar` çalıştırılmaz: FPM havuzunda
 * `proc_open` kapalıdır ve istek zaman aşımı yedek süresinden kısadır. İş, ayrı uzun ömürlü bağlantıda (`ops_long`)
 * ve ayrı kuyrukta çalışır; böylece `retry_after` yedek bitmeden işi yeniden dağıtmaz.
 * Sonuç, isteyen yöneticiye veritabanı bildirimiyle iletilir.
 */
class RunBackupJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Saniye: en uzun yedek süresi (araç zaman aşımı ile uyumlu). */
    public int $timeout = 3600;

    /** @param  string  $scope  database | files | full */
    public function __construct(public readonly string $scope, public readonly ?int $actorId)
    {
        $this->onConnection((string) config('ops.backup.queue.connection'));
        $this->onQueue((string) config('ops.backup.queue.name'));
    }

    public function handle(BackupService $service): void
    {
        $actor = $this->actorId === null ? null : User::query()->find($this->actorId);

        try {
            $runs = $this->scope === 'full'
                ? $service->runAll(BackupTrigger::Manual, $actor)
                : [$service->run(BackupType::from($this->scope), BackupTrigger::Manual, $actor)];
        } catch (BackupException $exception) {
            $this->tell($actor, false, BackupMessages::forCode($exception->reason));

            return;
        }

        foreach ($runs as $run) {
            $run->status === BackupStatus::Failed
                ? $this->tell($actor, false, __('ops_panel.backups.run.failed', ['reason' => BackupMessages::reason($run)]))
                : $this->tell($actor, true, __('ops_panel.backups.run.done', ['file' => $this->fileName($run)]));
        }
    }

    /** İş beklenmedik biçimde (zaman aşımı, işçi ölümü) düşerse isteyen yönetici bilgilendirilir. */
    public function failed(Throwable $exception): void
    {
        $actor = $this->actorId === null ? null : User::query()->find($this->actorId);

        $this->tell($actor, false, __('ops_panel.backups.run.failed', ['reason' => BackupMessages::forCode('unexpected')]));
    }

    private function fileName(BackupRun $run): string
    {
        return (string) $run->file_name;
    }

    private function tell(?User $actor, bool $success, string $title): void
    {
        if ($actor === null) {
            return;
        }

        ($success ? Notification::make()->success() : Notification::make()->danger())->title($title)->sendToDatabase($actor);
    }
}
