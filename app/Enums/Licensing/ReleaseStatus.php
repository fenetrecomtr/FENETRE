<?php

namespace App\Enums\Licensing;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/** Güncelleme paketinin yayın yaşam döngüsü durumu. */
enum ReleaseStatus: string implements HasColor, HasIcon, HasLabel
{
    case Processing = 'processing';
    case Failed = 'failed';
    case Draft = 'draft';
    case Published = 'published';
    case Withdrawn = 'withdrawn';

    public function getLabel(): string
    {
        return __('license.release_statuses.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Processing => 'info',
            self::Failed => 'danger',
            self::Draft => 'gray',
            self::Published => 'success',
            self::Withdrawn => 'warning',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Processing => Heroicon::OutlinedArrowPath,
            self::Failed => Heroicon::OutlinedExclamationTriangle,
            self::Draft => Heroicon::OutlinedPencilSquare,
            self::Published => Heroicon::OutlinedRocketLaunch,
            self::Withdrawn => Heroicon::OutlinedArrowUturnLeft,
        };
    }
}
