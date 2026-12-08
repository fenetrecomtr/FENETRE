<?php

namespace App\Services\Billing\Checkout;

use App\Services\Billing\Gateways\ProviderRedirectOrigins;

/**
 * Ödeme sayfasının yayın öncesi hazırlık denetimi: her dilde koşul ve gizlilik bağlantısı çözülebiliyor mu ve etkin
 * ödeme sağlayıcısının yönlendirme kökeni İçerik Güvenliği Politikasına türetilebiliyor mu? Boş liste hazır demektir.
 */
final class CheckoutReadiness
{
    public function __construct(
        private readonly CheckoutLegalLinks $legal,
        private readonly ProviderRedirectOrigins $origins,
    ) {}

    /** @return list<string> Yöneticiye gösterilecek sorunlar (geçerli dilde). */
    public function problems(): array
    {
        $problems = [];

        foreach (array_map('strval', array_keys((array) config('locales.supported'))) as $locale) {
            foreach ($this->legal->for($locale) as $document => $link) {
                if ($link === null) {
                    $problems[] = __('billing_gateways.config.legal_missing', ['document' => __('billing_gateways.config.documents.'.$document), 'locale' => $locale]);
                }
            }
        }

        foreach ($this->origins->unresolved() as $provider) {
            $problems[] = __('billing_gateways.config.redirect_origin_missing', ['gateway' => $provider]);
        }

        return $problems;
    }
}
