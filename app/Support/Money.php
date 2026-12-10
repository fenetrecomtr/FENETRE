<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use NumberFormatter;
use UnexpectedValueException;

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
        $formatter = self::formatter($this->currency, $locale);
        $digits = self::fractionDigits($this->currency, $locale);

        // Hesap BigDecimal ile yapılır; float yalnızca NumberFormatter'a verilen son gösterim adımıdır.
        $value = BigDecimal::of($this->amount)->toScale($digits, RoundingMode::HalfUp);

        $formatted = $formatter->formatCurrency((float) (string) $value, $this->currency);

        if ($formatted === false) {
            throw new UnexpectedValueException("Tutar biçimlenemedi ({$this->currency}, {$locale}): ".$formatter->getErrorMessage());
        }

        return $formatted;
    }

    /**
     * Para biriminin ondalık basamak sayısı (gösterim ve hesap aynı kaynağı kullanır).
     *
     * @return int<0, max>
     */
    public static function fractionDigits(string $currency, string $locale): int
    {
        return max(0, (int) self::formatter($currency, $locale)->getAttribute(NumberFormatter::FRACTION_DIGITS));
    }

    /** Vergi oranını (örn. `20.0000`) verilen dilin yüzde biçiminde döndürür; en çok iki ondalık gösterilir. */
    public static function percent(string $rate, string $locale): string
    {
        $formatter = new NumberFormatter($locale, NumberFormatter::PERCENT);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 2);

        // Oran yüzde olarak saklanır; NumberFormatter oranı (0-1) beklediği için 100'e bölünür (BigDecimal, float yok).
        $ratio = BigDecimal::of($rate)->dividedBy(100, 6, RoundingMode::HalfUp);

        return (string) $formatter->format((float) (string) $ratio);
    }

    private static function formatter(string $currency, string $locale): NumberFormatter
    {
        $formatter = new NumberFormatter($locale, NumberFormatter::CURRENCY);
        $formatter->setTextAttribute(NumberFormatter::CURRENCY_CODE, $currency);

        return $formatter;
    }
}
