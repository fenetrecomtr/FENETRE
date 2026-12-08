<?php

namespace App\Services\Ops\Backup;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/** Yedeğin kapsamı: veritabanı dökümü veya dosya arşivi (`ops:backup --type=full` ikisini ayrı kayıt olarak üretir). */
enum BackupType: string implements HasIcon, HasLabel
{
    case Database = 'database';
    case Files = 'files';

    public function getLabel(): string
    {
        return __('ops_panel.backups.types.'.$this->value);
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Database => Heroicon::OutlinedCircleStack,
            self::Files => Heroicon::OutlinedFolder,
        };
    }

    /** Dosya adı öneki (marka ve alan adı içermez). */
    public function filePrefix(): string
    {
        return match ($this) {
            self::Database => 'db',
            self::Files => 'files',
        };
    }
}
