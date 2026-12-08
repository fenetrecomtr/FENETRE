<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Filament\Resources\Cms\Services\ServiceResource;
use App\Livewire\Dashboard\Concerns\HasDashboardPlacement;
use App\Models\Cms\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Hizmet özeti: toplam hizmet sayfası, en az bir dilde yayımda olanlar ve henüz yayımlanmamış taslaklar. */
class ServicesSummary extends StatsOverviewWidget
{
    use AuthorizesWidgetByPermission;
    use HasDashboardPlacement;

    protected static ?int $sort = 52;

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = ['default' => 1, 'md' => 3];

    protected static function requiredPermission(): Permission
    {
        return Permission::CmsPagesView;
    }

    protected function getStats(): array
    {
        $services = Page::query()->where('kind', PageKind::Service->value);
        $total = (clone $services)->count();
        $published = (clone $services)->whereHas('translations', fn ($rows) => $rows->where('status', PublishStatus::Published->value))->count();
        $url = ServiceResource::getUrl('index');

        return [
            Stat::make(__('dashboard_widgets.services.total'), $total)->icon(Heroicon::OutlinedSquares2x2)->url($url),
            Stat::make(__('dashboard_widgets.services.published'), $published)->icon(Heroicon::OutlinedCheckCircle)->color('success')->url($url),
            Stat::make(__('dashboard_widgets.services.draft'), $total - $published)->icon(Heroicon::OutlinedPencilSquare)->color($total - $published > 0 ? 'warning' : 'gray')->url($url),
        ];
    }
}
