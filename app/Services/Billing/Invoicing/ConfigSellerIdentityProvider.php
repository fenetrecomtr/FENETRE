<?php

namespace App\Services\Billing\Invoicing;

use App\Contracts\Billing\SellerIdentityProvider;

/**
 * Satıcı kimliğini `config/billing.php` (ortam değişkenleri) üzerinden verir. Ad tanımlı değilse uygulama adına düşer;
 * böylece kodda sabit marka/kimlik bulunmaz. Yönetim ayarı eklendiğinde bu sınıf yerine ayar tabanlı sağlayıcı bağlanır.
 */
final class ConfigSellerIdentityProvider implements SellerIdentityProvider
{
    public function identity(): SellerIdentity
    {
        $seller = (array) config('billing.seller');

        return new SellerIdentity(
            (string) ($seller['name'] ?: config('app.name')),
            $seller['tax_office'] ?? null,
            $seller['tax_id'] ?? null,
            $seller['address'] ?? null,
            $seller['email'] ?? null,
            $seller['phone'] ?? null,
        );
    }

    public function countryCode(): string
    {
        return strtoupper((string) config('billing.seller_country'));
    }
}
