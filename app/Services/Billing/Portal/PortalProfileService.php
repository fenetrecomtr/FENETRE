<?php

namespace App\Services\Billing\Portal;

use App\Enums\Billing\TaxIdStatus;
use App\Models\Billing\BillingProfile;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Services\Billing\Checkout\CheckoutPreviewer;
use App\Services\Billing\Checkout\CheckoutRejected;
use App\Services\Billing\Checkout\TaxIdClassifier;
use App\Services\Billing\Profiles\BillingProfileResolver;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Müşterinin müşteri alanından fatura bilgisini (unvan, vergi no, adres) güncellemesi. Değişiklik yalnız bundan sonra
 * kesilecek belgeleri etkiler: kesilmiş faturalar ve yerleştirilmiş siparişler anlık görüntü taşır, değişmez.
 */
final class PortalProfileService
{
    /** Bir müşteri için saatte gönderilebilecek en çok profil değişikliği uyarısı. */
    private const NOTICE_LIMIT_PER_HOUR = 3;

    public function __construct(
        private readonly BillingProfileResolver $profiles,
        private readonly CheckoutPreviewer $previewer,
        private readonly TaxIdClassifier $classifier,
    ) {}

    public function profile(Customer $customer): BillingProfile
    {
        return $this->profiles->forCustomer($customer);
    }

    /**
     * @param  array{billing_name: string, tax_office: ?string, tax_id: ?string, country_code: string, city: ?string, postal_code: ?string, address: ?string, invoice_email: string}  $data
     *
     * @throws CheckoutRejected Vergi numarası geçersizse
     */
    public function update(Customer $customer, array $data): BillingProfile
    {
        $profile = $this->profiles->forCustomer($customer);
        $country = strtoupper($data['country_code']);
        $normalized = $this->classifier->normalize($data['tax_id']);
        $verification = $this->previewer->verifyTaxId($country, $normalized);

        if ($normalized !== null && $verification->status === TaxIdStatus::Invalid) {
            throw new CheckoutRejected('tax_id', 'site_customer_area.errors.tax_id_invalid');
        }

        $previousEmail = $profile->invoice_email;
        $previousTaxId = $profile->tax_id;

        $profile->forceFill([
            'billing_name' => $data['billing_name'],
            'tax_office' => $data['tax_office'],
            'tax_id_type' => $this->classifier->classify($country, $normalized),
            'tax_id' => $normalized,
            'tax_id_status' => $normalized === null ? TaxIdStatus::Unchecked : $verification->status,
            'tax_id_checked_at' => $normalized === null ? null : now(),
            'country_code' => $country,
            'city' => $data['city'],
            'postal_code' => $data['postal_code'],
            'address' => $data['address'],
            'invoice_email' => $data['invoice_email'],
        ])->save();

        if ($previousEmail !== $profile->invoice_email || $previousTaxId !== $profile->tax_id) {
            $this->warnPreviousAddresses($customer, $previousEmail);
        }

        return $profile;
    }

    /** Arayüz ve e-posta dili: hesapta ve müşteri kaydında birlikte değişir. */
    public function changeLanguage(Customer $customer, CustomerAccount $account, string $language): void
    {
        $account->update(['locale' => $language]);
        $customer->update(['locale' => $language]);
    }

    /** Hesap sahibinin fark edebilmesi için eski fatura e-postasına ve müşteri e-postasına uyarı gider (kuyruğa verilir). */
    private function warnPreviousAddresses(Customer $customer, ?string $previousEmail): void
    {
        $recipients = array_values(array_unique(array_filter([$previousEmail, $customer->email], fn (?string $email): bool => filled($email))));

        // Müşteri başına saatte en çok `NOTICE_LIMIT_PER_HOUR` uyarı: profil alanları serbest yazıldığından bu uç
        // keyfi bir adrese e-posta yağdırmak için kullanılamasın.
        RateLimiter::attempt('billing-portal-profile-notice:'.$customer->id, self::NOTICE_LIMIT_PER_HOUR, function () use ($recipients, $customer): void {
            foreach ($recipients as $recipient) {
                Mail::to($recipient)->queue(new PortalProfileChangedMail($customer));
            }
        }, 3600);
    }
}
