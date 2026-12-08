<?php

namespace App\Enums\Monitoring;

use Filament\Support\Contracts\HasLabel;

/** Bakım penceresinin tekrar biçimi. */
enum MaintenanceRecurrence: string implements HasLabel
{
    case None = 'none';
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';

    public function getLabel(): string
    {
        return __('monitoring.recurrences.'.$this->value);
    }
}
