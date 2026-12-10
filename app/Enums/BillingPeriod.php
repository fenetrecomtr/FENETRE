<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Fiyatın dönemi: aylık, yıllık veya tek seferlik. */
enum BillingPeriod: string implements HasColor, HasLabel
{
    case Monthly = 'monthly';
    case Yearly = 'yearly';
    case OneTime = 'one_time';

    public function getLabel(): string
    {
        return $this->labelIn(app()->getLocale());
    }

    /** Etiketi uygulama dilinden bağımsız, verilen dilde döndürür (makine-okur çıktılar için). */
    public function labelIn(string $locale): string
    {
        return __('catalog.periods.'.$this->value, [], $locale);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Monthly => 'info',
            self::Yearly => 'success',
            self::OneTime => 'gray',
        };
    }
}
