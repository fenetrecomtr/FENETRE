<?php

namespace App\Contracts\Billing;

/**
 * Para aritmetiği sözleşmesi. Tüm tutarlar ondalık METİN olarak alınır/döner (float kullanılmaz);
 * sonuçlar veritabanı sütunuyla (DECIMAL(19,4)) uyumlu olarak dört ondalık basamaklı biçimdedir
 * ve para biriminin ondalık basamağına HalfUp ile yuvarlanır.
 */
interface MoneyCalculator
{
    /** Para biriminin ondalık basamak sayısı (TRY/EUR/USD için 2). */
    public function scale(string $currency): int;

    /** Tutarı para biriminin basamağına HalfUp yuvarlar ve dört basamaklı biçimde döndürür. */
    public function round(string $amount, string $currency): string;

    public function add(string $a, string $b): string;

    public function subtract(string $a, string $b): string;

    /**
     * Tutarların toplamı (dört basamaklı); boş liste sıfırdır.
     *
     * @param  list<string>  $amounts
     */
    public function sum(array $amounts): string;

    /** Tutarı çarpanla çarpar ve para birimine yuvarlar. */
    public function multiply(string $amount, string $factor, string $currency): string;

    /** Tutarın yüzdesi (örn. %20): `amount * percent / 100`, para birimine yuvarlanmış. */
    public function percentOf(string $amount, string $percent, string $currency): string;

    /** Tutarı `numerator / denominator` oranıyla orantılar (proration), para birimine yuvarlanmış. */
    public function ratio(string $amount, int $numerator, int $denominator, string $currency): string;

    /**
     * Tutarı ağırlıklara göre kuruş kaybı olmadan böler (en büyük kalan yöntemi): sonuçların toplamı tam olarak `$total`tır.
     *
     * @param  list<string>  $weights  Negatif olmayan ağırlıklar (en az biri pozitif)
     * @return list<string>
     */
    public function allocate(string $total, array $weights, string $currency): array;

    /** -1, 0 veya 1 döndürür. */
    public function compare(string $a, string $b): int;

    public function isZero(string $amount): bool;

    public function isPositive(string $amount): bool;

    /** Sağlayıcıların kullandığı en küçük birime (kuruş/cent) çevirir; yalnız rakamlardan oluşan metin. */
    public function toMinorUnits(string $amount, string $currency): string;

    /** En küçük birimden dört basamaklı tutara çevirir. */
    public function fromMinorUnits(string $minorUnits, string $currency): string;
}
