<?php

namespace App\Services\Billing\Checkout;

use App\Enums\Billing\TaxIdStatus;
use App\Enums\Billing\TaxIdType;
use App\Enums\CustomerType;
use App\Models\Customer;
use App\Services\Billing\Profiles\BillingProfileResolver;
use App\Services\Billing\Tax\TaxIdVerification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Ödeme formundaki alıcıyı müşteriye bağlar.
 *  - E-posta kayıtlı değilse: yeni müşteri ve faturalama profili açılır.
 *  - E-posta kayıtlıysa (vergi numarası eşleşse de eşleşmese de): `ExistingCustomerConflict`; alıcı e-posta sahibi
 *    olduğunu o adrese gelen parola bağlantısıyla hesabına girerek kanıtlar. Böylece kimse bir müşterinin e-postasıyla onun adına sipariş/ödeme
 *    bağlantısı/bildirim üretemez ve yanıt vergi numarası tahminine göre değişmez (kayıtlı profil form verisiyle ezilmez).
 */
final class CheckoutCustomerResolver
{
    /** E-posta kilidinin en uzun ömrü ve bekleme süresi (saniye). */
    private const LOCK_SECONDS = 15;

    private const LOCK_WAIT_SECONDS = 10;

    public function __construct(
        private readonly BillingProfileResolver $profiles,
    ) {}

    /**
     * @throws ExistingCustomerConflict
     */
    public function resolve(CheckoutBuyer $buyer, ?string $normalizedTaxId, TaxIdType $type, TaxIdVerification $verification, string $currency): Customer
    {
        $email = mb_strtolower($buyer->email);

        // Varlık kontrolü ile oluşturma e-posta bazlı kilitle birleştirilir: aynı adresle eşzamanlı iki gönderim
        // (iki sekme, çift tıklama) çift müşteri açamaz. `customers.email` benzersiz değildir; koruma burada sağlanır.
        return Cache::lock('billing:checkout-customer:'.hash('sha256', $email), self::LOCK_SECONDS)->block(
            self::LOCK_WAIT_SECONDS,
            function () use ($buyer, $email, $normalizedTaxId, $type, $verification, $currency): Customer {
                // Sütun harf duyarsız karşılaştırılır (`utf8mb4_unicode_ci`); `LOWER()` e-posta indeksini devre dışı bırakırdı.
                $existing = Customer::query()->where('email', $email)->orderBy('id')->first();

                if ($existing !== null) {
                    throw new ExistingCustomerConflict($existing);
                }

                return DB::transaction(fn (): Customer => $this->create($buyer, $normalizedTaxId, $type, $verification, $currency));
            },
        );
    }

    private function create(CheckoutBuyer $buyer, ?string $normalizedTaxId, TaxIdType $type, TaxIdVerification $verification, string $currency): Customer
    {
        $customer = new Customer;
        $customer->forceFill([
            'type' => $type === TaxIdType::TrTckn || $type === TaxIdType::None ? CustomerType::Individual : CustomerType::Organization,
            'name' => $buyer->name,
            'legal_name' => $buyer->name,
            'tax_office' => $buyer->taxOffice,
            'tax_number' => $normalizedTaxId,
            'email' => $buyer->email,
            'country_code' => $buyer->country,
            'city' => $buyer->city,
            'address' => $buyer->address,
            'locale' => $buyer->locale,
        ])->save();

        $profile = $this->profiles->forCustomer($customer);
        $profile->forceFill([
            'billing_name' => $buyer->name,
            'tax_office' => $buyer->taxOffice,
            'tax_id_type' => $type,
            'tax_id' => $normalizedTaxId,
            'tax_id_status' => $normalizedTaxId === null ? TaxIdStatus::Unchecked : $verification->status,
            'tax_id_checked_at' => $normalizedTaxId === null ? null : now(),
            'country_code' => $buyer->country,
            'city' => $buyer->city,
            'postal_code' => $buyer->postalCode,
            'address' => $buyer->address,
            'invoice_email' => $buyer->email,
            'preferred_currency' => $currency,
            'locale' => $buyer->locale,
        ])->save();

        return $customer;
    }
}
