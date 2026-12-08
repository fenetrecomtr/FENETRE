<?php

namespace App\Services\Billing\Checkout;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Site\Routing\SiteUrlGenerator;

/**
 * Satın alınabilir plan yokken ödeme sayfasının sunduğu çıkış yolları: yayımdaki fiyatlandırma ve iletişim sayfaları.
 * Sayfa o dilde yayımda değilse bağlantı verilmez (adres kodda sabit değildir).
 */
final class CheckoutOfferLinks
{
    public function __construct(private readonly SiteUrlGenerator $urls) {}

    /** @return array{pricing: string|null, contact: string|null} */
    public function for(string $locale): array
    {
        return [
            'pricing' => $this->page(PageKind::Pricing, $locale),
            'contact' => $this->page(PageKind::Contact, $locale),
        ];
    }

    private function page(PageKind $kind, string $locale): ?string
    {
        $page = Page::query()->where('kind', $kind)->first();

        return $page === null ? null : $this->urls->path($page, $locale);
    }
}
