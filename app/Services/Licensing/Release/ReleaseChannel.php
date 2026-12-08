<?php

namespace App\Services\Licensing\Release;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Sürümün yayın kanalı. `stable` her lisansa sunulur; `beta` yalnızca beta kanalını izleyen lisanslara.
 */
enum ReleaseChannel: string implements HasColor, HasLabel
{
    case Stable = 'stable';
    case Beta = 'beta';

    public function getLabel(): string
    {
        return __('license_releases.channels.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Stable => 'success',
            self::Beta => 'warning',
        };
    }

    /**
     * Bu kanalı izleyen lisansa sunulabilecek sürüm kanalları.
     *
     * @return list<self>
     */
    public function visibleChannels(): array
    {
        return match ($this) {
            self::Stable => [self::Stable],
            self::Beta => [self::Stable, self::Beta],
        };
    }
}
