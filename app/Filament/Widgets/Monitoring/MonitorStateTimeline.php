<?php

namespace App\Filament\Widgets\Monitoring;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Filament\Resources\Monitoring\Support\MonitorMetrics;
use App\Models\Monitoring\InstallationMonitor;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;

/**
 * Durum çizelgesi: son 90 günün günlük çubukları ile son 24 saatin saatlik şeridi. Her hücre renk, desen ve
 * metin etiketi taşır (erişilebilirlik).
 */
class MonitorStateTimeline extends Widget
{
    use AuthorizesWidgetByPermission;

    /** Gün çubuğu sayısı. */
    private const DAYS = 90;

    /** Saat şeridi hücre sayısı. */
    private const HOURS = 24;

    protected static bool $isDiscovered = false;

    protected string $view = 'filament.monitoring.state-timeline';

    protected int|string|array $columnSpan = 'full';

    /** Sayfanın kaydı (kaynak sayfaları widget'a `record` olarak geçirir). */
    public ?Model $record = null;

    protected static function requiredPermission(): Permission
    {
        return Permission::MonitoringView;
    }

    /** @return array{days: list<array<string, mixed>>, hours: list<array<string, mixed>>} */
    public function timelines(): array
    {
        $monitor = $this->record;

        if (! $monitor instanceof InstallationMonitor) {
            return ['days' => [], 'hours' => []];
        }

        $metrics = app(MonitorMetrics::class);

        return [
            'days' => $metrics->timeline($monitor, 'day', self::DAYS),
            'hours' => $metrics->timeline($monitor, 'hour', self::HOURS),
        ];
    }
}
