<?php

namespace App\Services\Billing\Profiles;

use App\Contracts\Billing\SellerIdentityProvider;
use App\Enums\Billing\TaxIdStatus;
use App\Enums\Billing\TaxIdType;
use App\Models\Billing\BillingProfile;
use App\Models\Customer;
use App\Services\Billing\Tax\TaxCalculator;

/**
 * Müşterinin faturalama profilini çözer; yoksa müşteri kartındaki bilgilerden üretir. Boş profil önceden açılmaz:
 * ilk sipariş veya yönetici eylemi bu sınıfı çağırdığında oluşur.
 */
final class BillingProfileResolver
{
    public function __construct(
        private readonly SellerIdentityProvider $seller,
        private readonly TaxCalculator $tax,
    ) {}

    public function forCustomer(Customer $customer): BillingProfile
    {
        $existing = BillingProfile::query()->where('customer_id', $customer->id)->first();

        if ($existing !== null) {
            return $existing;
        }

        $country = strtoupper($customer->country_code ?: $this->seller->countryCode());
        $taxId = $customer->tax_number !== null && $customer->tax_number !== '' ? $customer->tax_number : null;

        $profile = new BillingProfile;
        $profile->customer_id = $customer->id;
        $profile->forceFill([
            'billing_name' => $customer->legal_name ?: $customer->name,
            'tax_office' => $customer->tax_office,
            'tax_id_type' => $this->guessTaxIdType($country, $taxId),
            'tax_id' => $taxId,
            'tax_id_status' => TaxIdStatus::Unchecked,
            'country_code' => $country,
            'city' => $customer->city,
            'address' => $customer->address,
            'invoice_email' => $customer->email,
            'locale' => $customer->locale,
        ])->save();

        return $profile;
    }

    /** Numara biçiminden tür tahmini: TR'de 10 hane VKN, 11 hane TCKN; AB'de KDV no; diğeri "diğer". */
    private function guessTaxIdType(string $country, ?string $taxId): TaxIdType
    {
        if ($taxId === null) {
            return TaxIdType::None;
        }

        $compact = preg_replace('/[\s.\-]+/', '', $taxId) ?? $taxId;

        if ($country === 'TR' && ctype_digit($compact)) {
            return strlen($compact) === 11 ? TaxIdType::TrTckn : TaxIdType::TrVkn;
        }

        return $this->tax->isEuMember($country) ? TaxIdType::EuVat : TaxIdType::Other;
    }
}
