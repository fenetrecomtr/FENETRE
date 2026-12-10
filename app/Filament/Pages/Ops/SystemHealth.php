<?php

namespace App\Filament\Pages\Ops;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Models\Ops\HealthCheckResult;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthRunner;
use App\Services\Ops\Health\HealthStatus;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use UnitEnum;

/**
 * Sistem: sağlık denetimleri. Her denetim için durum kartı, son 24 saatin saatlik çizelgesi ve "Şimdi Çalıştır"
 * eylemi. Sayfa 30 saniyede bir kendini yeniler; veriyi `HealthRunner` ile kaydedilen son sonuçlardan okur.
 */
class SystemHealth extends Page
{
    use AuthorizesByPermission;

    /** "Şimdi Çalıştır" için kullanıcı başına dakikalık sınır. */
    private const RUNS_PER_MINUTE = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?int $navigationSort = 60;

    protected static ?string $slug = 'system/health';

    protected string $view = 'filament.ops.health.page';

    /** Bu istekte okunan son sonuçlar: `cards()` ve `overall()` aynı sorguyu iki kez çalıştırmasın. */
    /** @var Collection<string, HealthCheckResult>|null */
    protected ?Collection $latestResults = null;

    protected static function requiredPermission(): Permission
    {
        return Permission::SystemHealthView;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.system');
    }

    public static function getNavigationLabel(): string
    {
        return __('ops_panel.health.navigation');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ops_panel.health.title');
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('runChecks')
                ->label(__('ops_panel.health.actions.run'))
                ->icon(Heroicon::OutlinedPlay)
                ->visible(fn (): bool => Gate::allows(Permission::SystemHealthRun->value))
                ->action(fn () => $this->runChecks()),
        ];
    }

    /** Tüm denetimleri şimdi çalıştırır (kullanıcı başına dakikada en çok 6 kez). */
    public function runChecks(): void
    {
        abort_unless(Gate::allows(Permission::SystemHealthRun->value), 403);

        $key = 'ops-health-run:'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, self::RUNS_PER_MINUTE)) {
            Notification::make()->warning()->title(__('ops_panel.health.notifications.throttled', ['seconds' => RateLimiter::availableIn($key)]))->send();

            return;
        }

        RateLimiter::hit($key, 60);

        $runner = app(HealthRunner::class);
        $summary = $runner->summarize($runner->run());
        $this->latestResults = null;

        Notification::make()
            ->title(__('ops_panel.health.notifications.completed', ['status' => $summary->overall->getLabel()]))
            ->color($summary->overall->getColor())
            ->send();
    }

    /**
     * Sayfadaki kartlar: her denetim için en son sonuç (hiç çalışmamışsa `null`).
     *
     * @return list<array{key: HealthCheckKey, result: HealthCheckResult|null}>
     */
    public function cards(): array
    {
        $latest = $this->latestResults();

        return array_map(
            fn (HealthCheckKey $key): array => ['key' => $key, 'result' => $latest->get($key->value)],
            HealthCheckKey::cases(),
        );
    }

    /** Genel durum (en kötü denetim). */
    public function overall(): HealthStatus
    {
        return app(HealthRunner::class)->summarize($this->latestResults())->overall;
    }

    /** @return Collection<string, HealthCheckResult> */
    private function latestResults(): Collection
    {
        return $this->latestResults ??= app(HealthRunner::class)->latest();
    }

    /**
     * Son 24 saatin saatlik çizelgesi: denetim anahtarı => 24 saatlik dilim (en eskiden en yeniye), her dilim o saatteki
     * en kötü durum ya da veri yoksa `null`.
     *
     * @return array<string, list<HealthStatus|null>>
     */
    public function timeline(): array
    {
        $now = now()->startOfHour();
        $hours = collect(range(23, 0))->map(fn (int $ago): string => $now->copy()->subHours($ago)->format('Y-m-d H:00:00'));

        /** @var Collection<int, object{check_key: string, bucket: string, severity: int, known: int}> $rows */
        $rows = collect(DB::table('health_check_results')
            ->selectRaw("check_key, DATE_FORMAT(checked_at, '%Y-%m-%d %H:00:00') AS bucket, MAX(CASE status WHEN 'critical' THEN 2 WHEN 'warning' THEN 1 ELSE 0 END) AS severity, SUM(status <> 'unknown') AS known")
            ->where('checked_at', '>=', $now->copy()->subHours(23))
            ->groupBy('check_key', 'bucket')
            ->get());

        $byKey = $rows->groupBy('check_key');
        $timeline = [];

        foreach (HealthCheckKey::cases() as $key) {
            $buckets = $byKey->get($key->value, collect())->keyBy('bucket');
            $timeline[$key->value] = array_values($hours->map(function (string $hour) use ($buckets): ?HealthStatus {
                $row = $buckets->get($hour);

                return match (true) {
                    $row === null => null,
                    (int) $row->severity === 2 => HealthStatus::Critical,
                    (int) $row->severity === 1 => HealthStatus::Warning,
                    (int) $row->known === 0 => HealthStatus::Unknown,
                    default => HealthStatus::Ok,
                };
            })->all());
        }

        return $timeline;
    }

    /**
     * Ölçü değerini okunur metne çevirir (`last_run_age_seconds` -> `42`; birim etiketi çeviriden gelir).
     *
     * @param  array<string, scalar|null>  $metrics
     * @return list<array{label: string, value: string}>
     */
    public function metricRows(array $metrics): array
    {
        $rows = [];

        foreach ($metrics as $name => $value) {
            if ($value === null) {
                continue;
            }

            $rows[] = ['label' => __('ops_panel.health.metrics.'.$name), 'value' => (string) $value];
        }

        return $rows;
    }
}
