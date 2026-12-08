<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** Kuyruğa düşen talebin atanma stratejisi. */
enum AssignmentStrategy: string implements HasLabel
{
    case Manual = 'manual';
    case RoundRobin = 'round_robin';
    case LeastOpen = 'least_open';

    public function getLabel(): string
    {
        return __('support.assignment_strategy.'.$this->value);
    }
}
