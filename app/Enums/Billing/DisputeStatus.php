<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Ödeme itirazı (chargeback) durumu. */
enum DisputeStatus: string implements HasColor, HasLabel
{
    use HasLangLabel;

    case NeedsResponse = 'needs_response';
    case UnderReview = 'under_review';
    case Won = 'won';
    case Lost = 'lost';
    case Closed = 'closed';

    public function getColor(): string
    {
        return match ($this) {
            self::NeedsResponse => 'danger',
            self::UnderReview => 'warning',
            self::Won => 'success',
            self::Lost => 'danger',
            self::Closed => 'gray',
        };
    }
}
