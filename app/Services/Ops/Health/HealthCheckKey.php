<?php

namespace App\Services\Ops\Health;

/** Sağlık denetimlerinin kararlı anahtarları (veritabanında ve çeviri dosyasında kullanılır). */
enum HealthCheckKey: string
{
    case Database = 'database';
    case Migrations = 'migrations';
    case Queue = 'queue';
    case Scheduler = 'scheduler';
    case Cache = 'cache';
    case Storage = 'storage';
    case DiskSpace = 'disk_space';
    case Reverb = 'reverb';
    case Search = 'search';
    case Mail = 'mail';
    case SigningKeys = 'signing_keys';
    case SigningKeyFiles = 'signing_key_files';
    case Backup = 'backup';
    case ErrorRate = 'error_rate';

    public function label(): string
    {
        return __('ops_panel.health.checks.'.$this->value);
    }
}
