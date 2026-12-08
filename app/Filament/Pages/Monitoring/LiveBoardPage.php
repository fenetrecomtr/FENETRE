<?php

namespace App\Filament\Pages\Monitoring;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/**
 * Canlı durum panosu sayfası: kurulum durumlarını Reverb sinyaliyle anında, bağlantı koptuğunda yoklamayla gösterir.
 * Veriyi `App\Livewire\Monitoring\LiveBoard` bileşeni üretir; bu sayfa yalnızca yetki ve yerleşim sağlar.
 */
class LiveBoardPage extends Page
{
    use AuthorizesByPermission;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'monitoring-live';

    protected string $view = 'filament.monitoring.live.page';

    protected static function requiredPermission(): Permission
    {
        return Permission::MonitoringView;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.monitoring');
    }

    public static function getNavigationLabel(): string
    {
        return __('monitoring_status.panel.live.navigation');
    }

    public function getTitle(): string|Htmlable
    {
        return __('monitoring_status.panel.live.title');
    }
}
