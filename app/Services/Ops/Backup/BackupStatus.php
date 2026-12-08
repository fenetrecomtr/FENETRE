<?php

namespace App\Services\Ops\Backup;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/** Yedek kaydının yaşam döngüsü: çalışıyor -> başarılı -> doğrulanmış; hata dalları ve saklama süresi dolmuş hâl. */
enum BackupStatus: string implements HasColor, HasIcon, HasLabel
{
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Verified = 'verified';
    case VerifyFailed = 'verify_failed';
    case Pruned = 'pruned';

    public function getLabel(): string
    {
        return __('ops_panel.backups.statuses.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Running => 'info',
            self::Succeeded => 'primary',
            self::Verified => 'success',
            self::Failed, self::VerifyFailed => 'danger',
            self::Pruned => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Running => Heroicon::OutlinedArrowPath,
            self::Succeeded => Heroicon::OutlinedCheckCircle,
            self::Verified => Heroicon::OutlinedShieldCheck,
            self::Failed, self::VerifyFailed => Heroicon::OutlinedXCircle,
            self::Pruned => Heroicon::OutlinedArchiveBoxXMark,
        };
    }

    /** Diskte geri yüklenebilir dosyası olan durum mu? */
    public function hasFile(): bool
    {
        return in_array($this, [self::Succeeded, self::Verified, self::VerifyFailed], true);
    }
}
