<?php

namespace App\Livewire\Dashboard\Concerns;

use App\Support\Dashboard\DashboardDomain;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

/**
 * Gerçek zamanlı akış: sunucu bir alan değiştiğinde `{domain, epoch}` sinyali yayınlar (veri taşımaz) ve
 * `panel/modules/realtime.js` bunu tarayıcıda `dashboard-domain-changed` Livewire olayına çevirir. Bu özellikle
 * bileşen yalnız KENDİ alanı (ya da yoklamanın `*` sinyali) için yeniden çizilir; yeniden hesap sunucuda yeniden
 * yetkilendirilir (bkz. `AuthorizesWidgetByPermission::bootAuthorizesWidgetByPermission`), böylece sinyal hiçbir veri
 * sızdırmaz. Bileşen alan başına son gördüğü çağı tutar; bundan eski ya da eşit çağlı (geç gelen/yinelenen) sinyal
 * yok sayılır.
 */
trait RefreshesOnDomainChange
{
    /**
     * Bileşenin ölçümlerinin bağlı olduğu alanlar.
     *
     * @return list<DashboardDomain>
     */
    abstract protected function refreshDomains(): array;

    /** @var array<string, int> Alan => bu bileşenin son işlediği çağ (sıra dışı sinyali elemek için). */
    #[Locked]
    public array $seenEpochs = [];

    #[On('dashboard-domain-changed')]
    public function onDashboardDomainChanged(string $domain = '*', int $epoch = 0): void
    {
        $listensTo = $domain === '*' || in_array($domain, array_map(fn (DashboardDomain $own): string => $own->value, $this->refreshDomains()), true);

        if (! $listensTo || $this->isStaleSignal($domain, $epoch)) {
            $this->skipRender();

            return;
        }

        if ($domain !== '*' && $epoch > 0) {
            $this->seenEpochs[$domain] = $epoch;
        }
    }

    /** Bu bileşen aynı ya da daha yeni çağı zaten işlediyse sinyal bayattır (yoklama `*` ve çağsız sinyal hep geçer). */
    private function isStaleSignal(string $domain, int $epoch): bool
    {
        return $domain !== '*' && $epoch > 0 && $epoch <= ($this->seenEpochs[$domain] ?? 0);
    }
}
