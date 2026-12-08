<?php

namespace App\Services\Ops\Backup;

use Filament\Support\Contracts\HasLabel;

/** Yedeği başlatan kaynak. */
enum BackupTrigger: string implements HasLabel
{
    case Schedule = 'schedule';
    case Manual = 'manual';
    case Predeploy = 'predeploy';

    public function getLabel(): string
    {
        return __('ops_panel.backups.triggers.'.$this->value);
    }
}
