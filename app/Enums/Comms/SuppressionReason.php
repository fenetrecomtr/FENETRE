<?php

namespace App\Enums\Comms;

/** Bastırma listesine alınma nedeni. */
enum SuppressionReason: string
{
    case BounceHard = 'bounce_hard';
    case BounceSoft = 'bounce_soft';
    case Complaint = 'complaint';
    case Invalid = 'invalid';
    case Unsubscribe = 'unsubscribe';
    case Manual = 'manual';

    /**
     * Teslim edilebilirliği bozan kalıcı nedenler: işlemsel iletileri de durdurur. Tekrarlayan geçici geri dönüş
     * (`BounceSoft`, dolu kutu gibi) geçicidir ve yalnız kapatılabilir iletileri durdurur; güvenlik iletisi yine denenir.
     */
    public function blocksTransactional(): bool
    {
        return in_array($this, [self::BounceHard, self::Complaint, self::Invalid], true);
    }

    public function label(): string
    {
        return __('comms.suppression_reasons.'.$this->value);
    }
}
