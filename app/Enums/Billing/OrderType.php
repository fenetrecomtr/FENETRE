<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Siparişin türü. */
enum OrderType: string implements HasColor, HasLabel
{
    use HasLangLabel;

    case NewSubscription = 'new_subscription';
    case AddModule = 'add_module';
    case PlanChange = 'plan_change';
    case Renewal = 'renewal';
    case OneTime = 'one_time';
    case Manual = 'manual';

    public function getColor(): string
    {
        return match ($this) {
            self::NewSubscription => 'info',
            self::AddModule => 'info',
            self::PlanChange => 'info',
            self::Renewal => 'success',
            self::OneTime => 'gray',
            self::Manual => 'gray',
        };
    }
}
