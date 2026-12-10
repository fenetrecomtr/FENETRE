<?php

namespace App\Filament\Pages\Support\Reports;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Filament\Widgets\Support\ReportAgentBreakdown;
use App\Filament\Widgets\Support\ReportCategoryChart;
use App\Filament\Widgets\Support\ReportChannelChart;
use App\Filament\Widgets\Support\ReportCsatChart;
use App\Filament\Widgets\Support\ReportOverviewStats;
use App\Filament\Widgets\Support\ReportQueueChart;
use App\Filament\Widgets\Support\ReportTagChart;
use App\Filament\Widgets\Support\ReportVolumeChart;
use App\Models\Support\DailyStat;
use App\Models\Support\SupportQueue;
use App\Services\Support\Reports\DurationFormatter;
use App\Services\Support\Reports\ReportFilterFactory;
use BackedEnum;
use Filament\Actions\ExportAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;
use UnitEnum;

/**
 * Destek Raporları: tarih aralığı ve kuyruk süzgeciyle hacim, ilk yanıt/çözüm süreleri, SLA uyumu, kuyruk/kategori/
 * kanal/etiket dağılımı, ekip performansı ve memnuniyet; altta günlük özet tablosu ve dışa aktarma.
 * Hesaplar `SupportReportService`'tedir; bu sınıf yalnız sunumdur.
 */
class SupportReports extends Dashboard implements HasTable
{
    use AuthorizesByPermission;
    use HasFiltersForm, InteractsWithTable {
        // Her iki özellik de aynı yardımcıyı tanımlar (içerikleri özdeştir); süzgeç formununkü kullanılır.
        HasFiltersForm::normalizeTableFilterValuesFromQueryString insteadof InteractsWithTable;
    }

    protected static string $routePath = 'support/reports';

    protected static ?string $slug = 'support/reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 12;

    protected static function requiredPermission(): Permission
    {
        return Permission::SupportReportsView;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.support');
    }

    public static function getNavigationLabel(): string
    {
        return __('support_portal.reports.title');
    }

    public function getTitle(): string|Htmlable
    {
        return __('support_portal.reports.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('support_portal.reports.subheading');
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'xl' => 4];
    }

    /** @return array<class-string> */
    public function getWidgets(): array
    {
        return [
            ReportOverviewStats::class,
            ReportVolumeChart::class,
            ReportCsatChart::class,
            ReportQueueChart::class,
            ReportCategoryChart::class,
            ReportChannelChart::class,
            ReportTagChart::class,
            ReportAgentBreakdown::class,
        ];
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                DatePicker::make('from')->label(__('support_portal.reports.filters.from'))->native(false)->maxDate(now())->default(now()->subDays(ReportFilterFactory::DEFAULT_DAYS - 1)),
                DatePicker::make('until')->label(__('support_portal.reports.filters.until'))->native(false)->maxDate(now())->default(now()),
                Select::make('queue_id')->label(__('support_portal.reports.filters.queue'))->placeholder(__('support_portal.reports.filters.all_queues'))
                    ->options(fn (): array => SupportQueue::query()->orderBy('sort')->get()->mapWithKeys(fn (SupportQueue $queue): array => [$queue->getKey() => (string) $queue->name])->all()),
            ])->columns(['default' => 1, 'md' => 3]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getFiltersFormContentComponent(),
            $this->getWidgetsContentComponent(),
            $this->tableSection(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->summaryQuery())
            ->heading(__('support_portal.reports.table.heading'))
            ->defaultSort('date', 'desc')
            ->headerActions([
                ExportAction::make()->exporter(DailyStatExporter::class)->authorize(Permission::SupportReportsExport),
            ])
            ->columns([
                TextColumn::make('date')->label(__('support_portal.reports.table.date'))->date()->sortable(),
                TextColumn::make('queue_id')->label(__('support_portal.reports.table.queue'))
                    ->formatStateUsing(fn (?int $state): string => $state === null ? __('support_portal.reports.table.all_queues') : $this->queueName($state)),
                TextColumn::make('created')->label(__('support_portal.reports.table.created'))->numeric()->alignEnd(),
                TextColumn::make('resolved')->label(__('support_portal.reports.table.resolved'))->numeric()->alignEnd(),
                TextColumn::make('reopened')->label(__('support_portal.reports.table.reopened'))->numeric()->alignEnd(),
                TextColumn::make('first_response_p50_seconds')->label(__('support_portal.reports.table.first_response_p50'))->formatStateUsing(fn (?int $state): string => DurationFormatter::short($state))->alignEnd(),
                TextColumn::make('first_response_p90_seconds')->label(__('support_portal.reports.table.first_response_p90'))->formatStateUsing(fn (?int $state): string => DurationFormatter::short($state))->alignEnd()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('resolution_p50_seconds')->label(__('support_portal.reports.table.resolution_p50'))->formatStateUsing(fn (?int $state): string => DurationFormatter::short($state))->alignEnd(),
                TextColumn::make('sla_first_met')->label(__('support_portal.reports.table.sla_first'))->alignEnd()
                    ->state(fn (DailyStat $record): string => $record->sla_first_total === 0 ? '—' : (Number::percentage(intdiv($record->sla_first_met * 100, $record->sla_first_total), locale: app()->getLocale()) ?: '—'))->fontFamily(FontFamily::Mono),
                TextColumn::make('sla_resolution_met')->label(__('support_portal.reports.table.sla_resolution'))->alignEnd()
                    ->state(fn (DailyStat $record): string => $record->sla_resolution_total === 0 ? '—' : (Number::percentage(intdiv($record->sla_resolution_met * 100, $record->sla_resolution_total), locale: app()->getLocale()) ?: '—'))->fontFamily(FontFamily::Mono),
                TextColumn::make('csat_sum')->label(__('support_portal.reports.table.csat_avg'))->alignEnd()
                    ->state(fn (DailyStat $record): string => $record->csat_count === 0 ? '—' : (Number::format($record->csat_sum / $record->csat_count, 2, locale: app()->getLocale()) ?: '—')),
            ])
            ->paginated([10, 25, 50]);
    }

    private function tableSection(): Component
    {
        return EmbeddedTable::make();
    }

    /**
     * Seçili aralık ve kuyruk için özet satırları (kuyruk seçilmediyse yalnız "tüm kuyruklar" satırları).
     *
     * @return Builder<DailyStat>
     */
    private function summaryQuery(): Builder
    {
        $filter = ReportFilterFactory::fromState($this->filters);

        return DailyStat::query()
            ->whereBetween('date', [$filter->from->toDateString(), $filter->until->toDateString()])
            ->when($filter->queueId === null, fn (Builder $query) => $query->whereNull('queue_id'), fn (Builder $query) => $query->where('queue_id', $filter->queueId));
    }

    private function queueName(int $id): string
    {
        static $names = null;
        $names ??= SupportQueue::query()->withTrashed()->get()->mapWithKeys(fn (SupportQueue $queue): array => [$queue->getKey() => (string) $queue->name])->all();

        return $names[$id] ?? '#'.$id;
    }
}
