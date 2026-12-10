<?php

namespace App\Filament\Widgets\Support;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Services\Support\Reports\DurationFormatter;
use Filament\Widgets\Widget;
use Illuminate\Support\Number;

/** Ajan başına çözülen talep, ilk yanıt süresi, yeniden açılma oranı, memnuniyet ve açık yük tablosu. */
class ReportAgentBreakdown extends Widget
{
    use AuthorizesWidgetByPermission;
    use ReportFilterAccess;

    protected static bool $isDiscovered = false;

    protected string $view = 'filament.support.reports.agents';

    protected int|string|array $columnSpan = 'full';

    protected static function requiredPermission(): Permission
    {
        return Permission::SupportReportsView;
    }

    /**
     * @return list<array{agent: string, resolved: int, first_response: string, reopen: string, csat: string, open_load: int}>
     */
    public function rows(): array
    {
        return array_map(fn (array $row): array => [
            'agent' => $row['agent'],
            'resolved' => $row['resolved'],
            'first_response' => DurationFormatter::short($row['first_response_avg']),
            'reopen' => $row['reopen_percent'] === null ? '—' : (Number::percentage($row['reopen_percent'], 0, locale: app()->getLocale()) ?: '—'),
            'csat' => $row['csat_average'] === null ? '—' : (Number::format($row['csat_average'], 2, locale: app()->getLocale()) ?: '—'),
            'open_load' => $row['open_load'],
        ], $this->reports()->agents($this->reportFilter()));
    }
}
