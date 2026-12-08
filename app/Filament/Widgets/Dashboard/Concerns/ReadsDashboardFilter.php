<?php

namespace App\Filament\Widgets\Dashboard\Concerns;

use App\Livewire\Dashboard\FilterState;
use App\Models\User;
use App\Services\Dashboard\DashboardPreferenceRepository;
use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\DashboardRangePreset;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Kontrol paneli süzgeç çubuğundaki dönem ve para birimi seçimini bileşene getirir. Süzgeç sayfadan `pageFilters`
 * olarak gelir (istemci kontrollü); `FilterState` doğrular, geçersizse kullanıcının kayıtlı varsayılanına düşer.
 */
trait ReadsDashboardFilter
{
    use InteractsWithPageFilters;

    protected function dashboardFilter(): DashboardFilter
    {
        $user = auth()->user();
        $fallback = $user instanceof User
            ? app(DashboardPreferenceRepository::class)->defaultFilter($user)
            : DashboardFilter::forPreset(DashboardRangePreset::Last30Days);

        return FilterState::resolve($this->pageFilters, $fallback);
    }
}
