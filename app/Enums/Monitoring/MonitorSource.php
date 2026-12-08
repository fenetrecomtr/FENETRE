<?php

namespace App\Enums\Monitoring;

use Filament\Support\Contracts\HasLabel;

/** İzleyicinin nasıl oluştuğu: lisans etkinleştirmesinden otomatik ya da elle. */
enum MonitorSource: string implements HasLabel
{
    case License = 'license';
    case Manual = 'manual';

    public function getLabel(): string
    {
        return __('monitoring.sources.'.$this->value);
    }
}
