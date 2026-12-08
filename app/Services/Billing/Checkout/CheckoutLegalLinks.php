<?php

namespace App\Services\Billing\Checkout;

use App\Enums\Cms\PageKind;
use App\Site\Rendering\Chrome\ChromeTargets;
use App\Site\Rendering\ResolvedLink;
use App\Site\Rendering\SiteLinks;
use App\Site\Routing\SiteUrlPolicy;

/**
 * Ödeme onayındaki koşul ve gizlilik bağlantıları. Ortam adresi (`billing.checkout.terms_url` / `privacy_url`) verilmişse
 * o kullanılır; boşsa panelde yayımlanmış yasal sayfanın o dildeki adresi çözülür. İkisi de yoksa bağlantı yoktur ve
 * yayın öncesi denetim bunu eksik sayar (`CheckoutReadiness`).
 */
final class CheckoutLegalLinks
{
    /** Belge => [ortam ayarı, CMS sayfa türü]. */
    private const DOCUMENTS = [
        'terms' => ['billing.checkout.terms_url', PageKind::Terms],
        'privacy' => ['billing.checkout.privacy_url', PageKind::Privacy],
    ];

    public function __construct(
        private readonly SiteLinks $links,
        private readonly SiteUrlPolicy $policy,
    ) {}

    /** @return array{terms: ResolvedLink|null, privacy: ResolvedLink|null} */
    public function for(string $locale): array
    {
        $resolved = [];
        $missing = [];

        foreach (self::DOCUMENTS as $name => [$setting, $kind]) {
            $resolved[$name] = $this->links->resolve(config($setting), $locale);

            if ($resolved[$name] === null) {
                $missing[$name] = $kind;
            }
        }

        if ($missing !== []) {
            $targets = ChromeTargets::load($locale, [], array_values($missing), [], $this->policy);

            foreach ($missing as $name => $kind) {
                $path = $targets->pageOfKind($kind)['path'] ?? null;
                $resolved[$name] = $path === null ? null : new ResolvedLink($path, external: false, newTab: false);
            }
        }

        return ['terms' => $resolved['terms'], 'privacy' => $resolved['privacy']];
    }
}
