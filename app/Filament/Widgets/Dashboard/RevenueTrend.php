<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Contracts\Dashboard\RevenueMetrics;
use App\Filament\Widgets\Dashboard\Concerns\ReadsDashboardFilter;
use App\Filament\Widgets\Dashboard\Support\MrrHistory;
use App\Filament\Widgets\Dashboard\Support\WidgetState;
use App\Livewire\Dashboard\Concerns\HasDashboardPlacement;
use App\Livewire\Dashboard\Concerns\RefreshesOnDomainChange;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\SeriesPoint;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Lang;

/**
 * Gelir grafiği: seçili dönemin tahsilatı (çubuk, para birimi başına ayrı seri) ve günlük MRR tarihçesi (çizgi).
 * Çubuk aralığı süreye göre otomatik seçilir (en çok 31 gün günlük, 180 güne kadar haftalık, sonrası aylık).
 * Para birimleri toplanmaz; her birim kendi serisidir.
 */
class RevenueTrend extends ChartWidget
{
    use AuthorizesWidgetByPermission;
    use HasDashboardPlacement;
    use ReadsDashboardFilter;
    use RefreshesOnDomainChange;

    /** Seri renkleri (para birimi sırasıyla); açık ve koyu temada okunur orta tonlar. */
    private const COLORS = ['#0f766e', '#b45309', '#4338ca', '#be123c'];

    protected static ?int $sort = 45;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = ['default' => 1, 'md' => 6, 'xl' => 8];

    protected static function requiredPermission(): Permission
    {
        return Permission::PaymentsView;
    }

    protected function refreshDomains(): array
    {
        return [DashboardDomain::Payments, DashboardDomain::Licenses];
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('dashboard_widgets.trend.heading');
    }

    public function getDescription(): string|Htmlable|null
    {
        $result = $this->series();

        return match (WidgetState::of($result)) {
            WidgetState::Error => Lang::string('dashboard_widgets.state.error_description'),
            WidgetState::Empty => Lang::string('dashboard_widgets.trend.empty'),
            WidgetState::Stale => Lang::string('dashboard_widgets.state.stale', ['age' => $result->asOf->diffForHumans(syntax: CarbonInterface::DIFF_ABSOLUTE, parts: 1)]),
            WidgetState::Ready => null,
        };
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $result = $this->series();
        $filter = $this->dashboardFilter();

        if (! WidgetState::of($result)->hasValue()) {
            return ['datasets' => [], 'labels' => []];
        }

        /** @var array<string, list<SeriesPoint>> $series */
        $series = (array) $result->value;
        $labels = self::axis($filter, self::grain($filter));
        $mrr = MrrHistory::between($filter->from, $filter->to);
        $datasets = [];
        $colorIndex = 0;

        foreach ($series as $currency => $points) {
            $byLabel = collect($points)->mapWithKeys(fn (SeriesPoint $point): array => [$point->label => $point->amount]);
            $color = self::COLORS[$colorIndex++ % count(self::COLORS)];

            $datasets[] = [
                'type' => 'bar',
                'label' => __('dashboard_widgets.trend.collected', ['currency' => $currency]),
                'data' => array_map(fn (string $label): string => $byLabel[$label] ?? '0', $labels),
                'backgroundColor' => $color,
            ];

            if (isset($mrr[$currency])) {
                $datasets[] = [
                    'type' => 'line',
                    'label' => __('dashboard_widgets.trend.mrr', ['currency' => $currency]),
                    'data' => array_map(fn (string $label): ?string => MrrHistory::latestOnOrBefore($mrr[$currency], $label), $labels),
                    'borderColor' => $color,
                    'borderDash' => [6, 4],
                    'pointRadius' => 2,
                    'spanGaps' => true,
                ];
            }
        }

        return [
            'datasets' => $datasets,
            'labels' => array_map(fn (string $label): string => CarbonImmutable::parse($label)->isoFormat('D MMM'), $labels),
        ];
    }

    /** @return MetricResult<array<string, list<SeriesPoint>>> */
    private function series(): MetricResult
    {
        $filter = $this->dashboardFilter();

        return app(RevenueMetrics::class)->series($filter, self::grain($filter));
    }

    /**
     * Eksenin tüm dilimleri: ödeme olmayan günler/haftalar/aylar da `0` ile görünsün diye aralığın başından sonuna
     * dilim başlangıçlarını (`Y-m-d`) sırayla üretir; kaynak (`EloquentRevenueMetrics`) ile aynı dilim sınırlarını kullanır.
     *
     * @return list<string>
     */
    private static function axis(DashboardFilter $filter, string $grain): array
    {
        $cursor = match ($grain) {
            'week' => $filter->from->startOfWeek(),
            'month' => $filter->from->startOfMonth(),
            default => $filter->from->startOfDay(),
        };
        $labels = [];

        while ($cursor->lessThan($filter->to)) {
            $labels[] = $cursor->toDateString();
            $cursor = match ($grain) {
                'week' => $cursor->addWeek(),
                'month' => $cursor->addMonth(),
                default => $cursor->addDay(),
            };
        }

        return $labels;
    }

    /** Aralık uzunluğuna göre çubuk kalınlığı. */
    private static function grain(DashboardFilter $filter): string
    {
        $days = (int) $filter->from->diffInDays($filter->to);

        return match (true) {
            $days <= 31 => 'day',
            $days <= 180 => 'week',
            default => 'month',
        };
    }
}
