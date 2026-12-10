<?php

namespace App\Services\Billing\Profiles;

use App\Contracts\Billing\SellerIdentityProvider;
use App\Enums\Billing\TaxIdStatus;
use App\Models\Billing\BillingProfile;
use App\Models\Customer;
use App\Services\Billing\Checkout\TaxIdClassifier;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Müşterinin faturalama profilini çözer; yoksa müşteri kartındaki bilgilerden üretir. Boş profil önceden açılmaz:
 * ilk sipariş veya yönetici eylemi bu sınıfı çağırdığında oluşur.
 */
final class BillingProfileResolver
{
    public function __construct(
        private readonly SellerIdentityProvider $seller,
        private readonly TaxIdClassifier $classifier,
    ) {}

    public function forCustomer(Customer $customer): BillingProfile
    {
        $existing = BillingProfile::query()->where('customer_id', $customer->id)->first();

        if ($existing !== null) {
            return $existing;
        }

        $country = strtoupper($customer->country_code ?: $this->seller->countryCode());
        $taxId = $this->classifier->normalize($customer->tax_number);

        $profile = new BillingProfile;
        $profile->customer_id = $customer->id;
        $profile->forceFill([
            'billing_name' => $customer->legal_name ?: $customer->name,
            'tax_office' => $customer->tax_office,
            'tax_id_type' => $this->classifier->classify($country, $taxId),
            'tax_id' => $taxId,
            'tax_id_status' => TaxIdStatus::Unchecked,
            'country_code' => $country,
            'city' => $customer->city,
            'address' => $customer->address,
            'invoice_email' => $customer->email,
            'locale' => $customer->locale,
        ]);

        try {
            $profile->save();
        } catch (UniqueConstraintViolationException) {
            // `customer_id` benzersizdir: eşzamanlı ilk isteklerden biri kaydı açar, diğerleri onu okur (500 vermez).
            return BillingProfile::query()->where('customer_id', $customer->id)->firstOrFail();
        }

        return $profile;
    }
}
