<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use NumberFormatter;

/**
 * Para değer nesnesi: tutar ondalık metin olarak tutulur (float kullanılmaz).
 */
final readonly class Money
{
    public function __construct(
        public string $amount,
        public string $currency,
    ) {}

    /** Tutarı verilen dilin para biçiminde döndürür (ondalık basamak para biriminden gelir). */
    public function format(string $locale): string
    {
        $formatter = new NumberFormatter($locale, NumberFormatter::CURRENCY);
        $formatter->setTextAttribute(NumberFormatter::CURRENCY_CODE, $this->currency);
        $digits = $formatter->getAttribute(NumberFormatter::FRACTION_DIGITS);

        // Hesap BigDecimal ile yapılır; float yalnızca NumberFormatter'a verilen son gösterim adımıdır.
        $value = BigDecimal::of($this->amount)->toScale($digits, RoundingMode::HalfUp);

        return $formatter->formatCurrency((float) (string) $value, $this->currency);
    }
}
