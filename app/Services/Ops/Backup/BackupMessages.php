<?php

namespace App\Services\Ops\Backup;

use App\Models\Ops\BackupRun;
use Illuminate\Support\Facades\Lang;

/** Yedek kaydındaki hata kodunun insan okunur karşılığı (kod çeviri anahtarıdır; bilinmeyen kod ham gösterilmez). */
final class BackupMessages
{
    public static function reason(BackupRun $run): string
    {
        return self::forCode($run->error_message);
    }

    public static function forCode(?string $code): string
    {
        $key = 'ops_panel.backups.errors.'.($code ?? 'unknown');

        return Lang::has($key) ? __($key) : __('ops_panel.backups.errors.unknown');
    }
}
