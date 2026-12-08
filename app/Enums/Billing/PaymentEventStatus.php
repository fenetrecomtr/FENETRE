<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Sağlayıcı olayının işlenme durumu. */
enum PaymentEventStatus: string implements HasColor, HasLabel
{
    use HasLangLabel;

    case Received = 'received';
    case Processing = 'processing';
    case Processed = 'processed';
    case Ignored = 'ignored';
    case Failed = 'failed';
    case NeedsReview = 'needs_review';

    public function getColor(): string
    {
        return match ($this) {
            self::Received => 'gray',
            self::Processing => 'info',
            self::Processed => 'success',
            self::Ignored => 'gray',
            self::Failed => 'danger',
            self::NeedsReview => 'warning',
        };
    }
}
