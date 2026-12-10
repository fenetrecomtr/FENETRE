<?php

namespace App\Services\Billing\Portal;

use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Services\Accounts\CustomerAreaUrls;

/**
 * Müşteri alanının gezintisi: yedi sekme. Aynı liste lg üstünde kenar çubuğuna, lg altında alt sekme
 * çubuğuna basılır (mobil uygulama düzeni). Etkin sekme `aria-current` ile işaretlenir.
 * Dar sekme hücresine sığmayan adlar için `site_customer_area.tab_labels` içindeki kısa ad yalnız sekme çubuğunda kullanılır.
 */
final class PortalNavigation
{
    /**
     * Sekme anahtarı => [sayfa (`CustomerAreaUrls::PAGES`), Heroicons adı]. Sıra gezinti sırasıdır; anahtar aynı zamanda
     * `site_customer_area.nav.*` çevirisidir.
     *
     * @var array<string, array{page: string, icon: string}>
     */
    public const TABS = [
        'overview' => ['page' => 'home', 'icon' => 'home'],
        'licenses' => ['page' => 'licenses', 'icon' => 'key'],
        'subscription' => ['page' => 'subscription', 'icon' => 'credit-card'],
        'invoices' => ['page' => 'invoices', 'icon' => 'document-text'],
        'history' => ['page' => 'history', 'icon' => 'clock'],
        'support' => ['page' => 'support', 'icon' => 'lifebuoy'],
        'profile' => ['page' => 'profile', 'icon' => 'user-circle'],
    ];

    public function __construct(private readonly CustomerAreaUrls $area) {}

    /**
     * @return array{items: list<array{label: string, href: string, icon: string, active: bool}>, tabs: list<array{label: string, href: string, icon: string, active: bool}>, sections: list<array{label: null, items: list<array{label: string, href: string, icon: string, active: bool}>}>, name: string, email: string}
     */
    public function build(Customer $customer, CustomerAccount $account, string $current): array
    {
        $items = [];
        $tabs = [];

        foreach (self::TABS as $key => $tab) {
            $item = [
                'label' => (string) __('site_customer_area.nav.'.$key),
                'href' => $this->area->url($tab['page']),
                'icon' => $tab['icon'],
                'active' => $key === $current,
            ];
            $items[] = $item;
            $tabs[] = trans()->has('site_customer_area.tab_labels.'.$key)
                ? [...$item, 'label' => (string) __('site_customer_area.tab_labels.'.$key)]
                : $item;
        }

        return [
            'items' => $items,
            'tabs' => $tabs,
            'sections' => [['label' => null, 'items' => $items]],
            'name' => (string) $customer->name,
            'email' => $account->email,
        ];
    }
}
