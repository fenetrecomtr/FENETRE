<?php

namespace App\Filament\Widgets\Support;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Services\Support\Reports\DurationFormatter;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Destek raporu özet kartları: hacim, ilk yanıt/çözüm süreleri, SLA uyumu ve memnuniyet. */
class ReportOverviewStats extends StatsOverviewWidget
{
    use AuthorizesWidgetByPermission;
    use ReportFilterAccess;

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    protected int|array|null $columns = ['default' => 1, 'sm' => 2, 'xl' => 4];

    protected static function requiredPermission(): Permission
    {
        return Permission::SupportReportsView;
    }

    protected function getStats(): array
    {
        $data = $this->reports()->overview($this->reportFilter());
        $label = fn (string $key): string => __('support_portal.reports.stats.'.$key);

        return [
            Stat::make($label('created'), $data['created'])->icon(Heroicon::OutlinedInboxArrowDown),
            Stat::make($label('resolved'), $data['resolved'])->icon(Heroicon::OutlinedCheckCircle)->color('success')
                ->description($label('reopened').': '.$data['reopened']),
            Stat::make($label('open_now'), $data['open_now'])->icon(Heroicon::OutlinedLifebuoy)->color('warning'),
            Stat::make($label('csat'), $data['csat_average'] === null ? $label('no_data') : number_format($data['csat_average'], 2, app()->getLocale() === 'en' ? '.' : ',', '').' / 5')
                ->icon(Heroicon::OutlinedFaceSmile)->description(__('support_portal.reports.stats.csat_detail', ['count' => $data['csat_count']])),
            Stat::make($label('first_response'), DurationFormatter::short($data['first_response_p50']))->icon(Heroicon::OutlinedClock)
                ->description($this->spread($data['first_response_p50'], $data['first_response_p90'])),
            Stat::make($label('resolution'), DurationFormatter::short($data['resolution_p50']))->icon(Heroicon::OutlinedWrenchScrewdriver)
                ->description($this->spread($data['resolution_p50'], $data['resolution_p90'])),
            $this->slaStat($label('sla_first'), $data['sla_first_percent'], $data['sla_first_met'], $data['sla_first_total']),
            $this->slaStat($label('sla_resolution'), $data['sla_resolution_percent'], $data['sla_resolution_met'], $data['sla_resolution_total']),
        ];
    }

    /** Ortanca ve %90 değerlerini tek açıklamada gösterir. */
    private function spread(?int $median, ?int $p90): string
    {
        if ($median === null) {
            return __('support_portal.reports.stats.no_data');
        }

        return __('support_portal.reports.stats.median_and_p90', ['median' => DurationFormatter::short($median), 'p90' => DurationFormatter::short($p90)]);
    }

    private function slaStat(string $label, ?int $percent, int $met, int $total): Stat
    {
        $stat = Stat::make($label, $percent === null ? __('support_portal.reports.stats.no_data') : '%'.$percent)->icon(Heroicon::OutlinedShieldCheck);

        return $percent === null
            ? $stat
            : $stat->description(__('support_portal.reports.stats.sla_detail', ['met' => $met, 'total' => $total]))->color($percent >= 90 ? 'success' : ($percent >= 70 ? 'warning' : 'danger'));
    }
}
