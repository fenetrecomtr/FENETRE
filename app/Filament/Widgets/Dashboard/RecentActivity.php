<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Livewire\Dashboard\Concerns\HasDashboardPlacement;
use App\Livewire\Dashboard\Concerns\RefreshesOnDomainChange;
use App\Support\Dashboard\DashboardDomain;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\Support\Htmlable;
use Spatie\Activitylog\Models\Activity;

/** Sistemdeki son etkinlikler (etkinlik günlüğünden). */
class RecentActivity extends TableWidget
{
    use AuthorizesWidgetByPermission;
    use HasDashboardPlacement;
    use RefreshesOnDomainChange;

    protected static ?int $sort = 110;

    protected int|string|array $columnSpan = 'full';

    protected static function requiredPermission(): Permission
    {
        return Permission::ActivityLogView;
    }

    protected function refreshDomains(): array
    {
        return [DashboardDomain::Activity];
    }

    protected function getTableHeading(): string|Htmlable|null
    {
        return __('dashboard.activity.heading');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Activity::query()->latest()->limit(10))
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('dashboard.activity.when'))
                    ->since(),
                TextColumn::make('description')
                    ->label(__('dashboard.activity.description')),
                TextColumn::make('causer.name')
                    ->label(__('dashboard.activity.causer'))
                    ->placeholder(__('dashboard.activity.system')),
                TextColumn::make('log_name')
                    ->label(__('dashboard.activity.log'))
                    ->badge(),
            ])
            ->paginated(false)
            ->emptyStateHeading(__('dashboard.activity.empty'));
    }
}
