<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Resmî e-belge bağlantı durumu. */
enum EDocumentStatus: string implements HasColor, HasLabel
{
    use HasLangLabel;

    case NotRequired = 'not_required';
    case Pending = 'pending';
    case Linked = 'linked';
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function getColor(): string
    {
        return match ($this) {
            self::NotRequired => 'gray',
            self::Pending => 'warning',
            self::Linked => 'info',
            self::Sent => 'info',
            self::Accepted => 'success',
            self::Rejected => 'danger',
        };
    }
}
