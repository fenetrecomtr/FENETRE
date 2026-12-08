<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Sipariş yaşam döngüsü durumu (geçişler `OrderStateMachine` içindedir). */
enum OrderStatus: string implements HasColor, HasLabel
{
    use HasLangLabel;

    case Cart = 'cart';
    case Pending = 'pending';
    case Paid = 'paid';
    case Fulfilled = 'fulfilled';
    case Failed = 'failed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case PartiallyRefunded = 'partially_refunded';

    public function getColor(): string
    {
        return match ($this) {
            self::Cart => 'gray',
            self::Pending => 'warning',
            self::Paid => 'info',
            self::Fulfilled => 'success',
            self::Failed => 'danger',
            self::Expired => 'gray',
            self::Cancelled => 'gray',
            self::Refunded => 'danger',
            self::PartiallyRefunded => 'warning',
        };
    }

    /** Kalem ve tutarlar bu durumda hâlâ yazılabilir (yalnız sepet). */
    public function isDraftingItems(): bool
    {
        return $this === self::Cart;
    }

    /** Müşteri/yönetici tarafından iptal edilebilir mi? */
    public function isCancellable(): bool
    {
        return in_array($this, [self::Cart, self::Pending], true);
    }

    /** Tahsilatı doğrulanmış sipariş mi (paid ve sonrası)? */
    public function isPaidOrBeyond(): bool
    {
        return in_array($this, [self::Paid, self::Fulfilled, self::Refunded, self::PartiallyRefunded], true);
    }
}
