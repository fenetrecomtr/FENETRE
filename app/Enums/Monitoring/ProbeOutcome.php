<?php

namespace App\Enums\Monitoring;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Tek bir denetimin sonucu: başarılı, başarılı ama yavaş, başarısız. */
enum ProbeOutcome: string implements HasColor, HasLabel
{
    case Ok = 'ok';
    case Slow = 'slow';
    case Fail = 'fail';

    public function getLabel(): string
    {
        return __('monitoring.outcomes.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Ok => 'success',
            self::Slow => 'warning',
            self::Fail => 'danger',
        };
    }

    /** Hedefe ulaşıldı mı? (yavaş yanıt da bir yanıttır) */
    public function isReachable(): bool
    {
        return $this !== self::Fail;
    }
}
