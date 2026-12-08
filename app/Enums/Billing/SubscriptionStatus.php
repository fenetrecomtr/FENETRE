<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Abonelik durumu. */
enum SubscriptionStatus: string implements HasColor, HasLabel
{
    use HasLangLabel;

    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Unpaid = 'unpaid';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function getColor(): string
    {
        return match ($this) {
            self::Trialing => 'info',
            self::Active => 'success',
            self::PastDue => 'warning',
            self::Unpaid => 'danger',
            self::Cancelled => 'gray',
            self::Expired => 'gray',
        };
    }

    /** Canlı abonelik durumu: lisans başına tekillik ve yetki hesabı bu durumlara göre yapılır. */
    public function isLive(): bool
    {
        return in_array($this, [self::Trialing, self::Active, self::PastDue, self::Unpaid], true);
    }
}
