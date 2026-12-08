<?php

namespace App\Services\Billing\Checkout;

use App\Enums\Billing\TaxIdType;
use App\Services\Billing\Tax\TaxCalculator;

/** Ülke ve numara biçiminden vergi numarası türünü çıkarır (kullanıcıya tür seçtirilmez). */
final class TaxIdClassifier
{
    public function __construct(private readonly TaxCalculator $tax) {}

    /** Boşluk, nokta ve tireleri atar, büyük harfe çevirir; boşsa null. */
    public function normalize(?string $taxId): ?string
    {
        $compact = strtoupper(preg_replace('/[\s.\-]+/', '', (string) $taxId) ?? '');

        return $compact === '' ? null : $compact;
    }

    public function classify(string $country, ?string $normalizedTaxId): TaxIdType
    {
        if ($normalizedTaxId === null) {
            return TaxIdType::None;
        }

        if (strtoupper($country) === 'TR' && ctype_digit($normalizedTaxId)) {
            return strlen($normalizedTaxId) === 11 ? TaxIdType::TrTckn : TaxIdType::TrVkn;
        }

        return $this->tax->isEuMember($country) ? TaxIdType::EuVat : TaxIdType::Other;
    }
}
