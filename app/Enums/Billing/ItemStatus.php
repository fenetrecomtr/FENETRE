<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Abonelik kaleminin durumu. */
enum ItemStatus: string implements HasColor, HasLabel
{
    use HasLangLabel;

    case Active = 'active';
    case ScheduledRemoval = 'scheduled_removal';
    case Removed = 'removed';

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::ScheduledRemoval => 'warning',
            self::Removed => 'gray',
        };
    }
}
