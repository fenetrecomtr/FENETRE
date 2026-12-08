<?php

namespace App\Filament\Widgets\Ops;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Filament\Pages\Ops\SystemHealth;
use App\Services\Ops\Health\HealthRunner;
use App\Services\Ops\Health\HealthStatus;
use Filament\Widgets\Widget;

/**
 * Kontrol paneli durum şeridi: genel sağlık durumu ve her durumdaki denetim sayısı; sağlık sayfasına bağlanır.
 * Kontrol paneline kaydı ayrı bir görevdir (otomatik keşif kapalı).
 */
class SystemHealthOverview extends Widget
{
    use AuthorizesWidgetByPermission;

    protected static bool $isDiscovered = false;

    protected string $view = 'filament.ops.health.overview';

    protected int|string|array $columnSpan = 'full';

    protected static function requiredPermission(): Permission
    {
        return Permission::SystemHealthView;
    }

    /**
     * @return array{overall: HealthStatus, counts: array<string, int>, url: string, checked: bool}
     */
    public function overview(): array
    {
        $runner = app(HealthRunner::class);
        $latest = $runner->latest();
        $summary = $runner->summarize($latest);

        return [
            'overall' => $summary->overall,
            'counts' => $summary->counts,
            'url' => SystemHealth::getUrl(),
            'checked' => $latest->isNotEmpty(),
        ];
    }
}
