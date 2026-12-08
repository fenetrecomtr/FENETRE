<?php

namespace App\Services\Ops\Backup;

use App\Enums\Comms\NotificationEvent;
use App\Models\Ops\BackupRun;
use App\Services\Comms\NotificationDispatcher;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Başarısız yedek veya doğrulama için yöneticilere bildirim verir ve `ops` günlüğüne yazar. Bildirim hattındaki bir
 * sorun yedekleme sonucunu değiştirmez.
 */
final class BackupNotifier
{
    public function __construct(private readonly NotificationDispatcher $dispatcher) {}

    public function failed(BackupRun $run): void
    {
        $this->announce($run, 'backup_failed');
    }

    public function verificationFailed(BackupRun $run): void
    {
        $this->announce($run, 'backup_verify_failed');
    }

    private function announce(BackupRun $run, string $event): void
    {
        activity('ops')
            ->performedOn($run)
            ->event($event)
            ->withProperties(['type' => $run->type->value, 'trigger' => $run->trigger->value, 'reason' => $run->error_message])
            ->log($event);

        try {
            $this->dispatcher->dispatch(NotificationEvent::SystemBackupFailed, [
                'subject' => $run,
                'dedupe' => $event.':'.$run->public_id,
                'data' => [
                    'backup.name' => $run->type->getLabel().' ('.$run->public_id.')',
                    'reason' => BackupMessages::reason($run),
                ],
            ]);
        } catch (Throwable $exception) {
            Log::warning('ops.backup_alert_failed', ['run' => $run->public_id, 'exception' => $exception::class]);
        }
    }
}
