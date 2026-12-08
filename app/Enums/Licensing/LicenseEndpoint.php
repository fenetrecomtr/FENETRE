<?php

namespace App\Enums\Licensing;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/** Lisans API'sinin uç noktaları (istek günlüğünde ve oran sınırlamada kullanılır). */
enum LicenseEndpoint: string implements HasColor, HasIcon, HasLabel
{
    case Activate = 'activate';
    case Check = 'check';
    case ModuleRequest = 'module/request';
    case UpdateCheck = 'update/check';
    case UpdateDownload = 'update/download';
    case UpdatePackage = 'update/package';

    public function getLabel(): string
    {
        return __('license.endpoints.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Activate => 'info',
            self::Check => 'info',
            self::ModuleRequest => 'info',
            self::UpdateCheck => 'gray',
            self::UpdateDownload => 'gray',
            self::UpdatePackage => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Activate => Heroicon::OutlinedBolt,
            self::Check => Heroicon::OutlinedShieldCheck,
            self::ModuleRequest => Heroicon::OutlinedPuzzlePiece,
            self::UpdateCheck => Heroicon::OutlinedArrowPath,
            self::UpdateDownload => Heroicon::OutlinedArrowDownTray,
            self::UpdatePackage => Heroicon::OutlinedArchiveBox,
        };
    }

    /** Rota adı: `license.activate`, `license.module.request` ... (istek günlüğünde uç noktayı bulmak için). */
    public function routeName(): string
    {
        return 'license.'.str_replace('/', '.', $this->value);
    }

    public static function forRouteName(?string $name): ?self
    {
        foreach (self::cases() as $endpoint) {
            if ($endpoint->routeName() === $name) {
                return $endpoint;
            }
        }

        return null;
    }
}
