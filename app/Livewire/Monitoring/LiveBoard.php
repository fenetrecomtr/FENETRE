<?php

namespace App\Livewire\Monitoring;

use App\Auth\Permission;
use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentStatus;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\Monitoring\StateChange;
use App\Services\Monitoring\Engine\EngineWatchdog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Canlı durum panosu: durum şeridi, dikkat gerektiren kurulumlar ve son durum geçişleri.
 *
 * Bileşen kendi verisini her yenilemede sunucudan ve yetki kontrolüyle okur. Yenileme tetikleyicileri
 * (Reverb sinyali, bağlantı kopukken yoklama) tarayıcı tarafındaki `monitoringLive` Alpine bileşenindedir
 * (`resources/js/panel/modules/monitoring-live.js`) ve `$wire.$refresh()` çağırır; bu sınıf yalnızca veri verir.
 */
class LiveBoard extends Component
{
    /** Bağlantı kopukken yoklama aralığı (sn); görünüm hem metne hem `monitoringLive` bileşenine bu değeri verir. */
    public const POLL_FALLBACK_SECONDS = 20;

    /** Akışta gösterilen son durum geçişi sayısı. */
    private const FEED_SIZE = 25;

    /** "Dikkat gerektirenler" listesinin en çok uzunluğu. */
    private const ATTENTION_LIMIT = 15;

    /** Her istekte (ilk açılış ve her Livewire çağrısı) yetki yeniden doğrulanır. */
    public function boot(): void
    {
        abort_unless(Gate::allows(Permission::MonitoringView->value), 403);

        // Panel açıkken ölü adam anahtarı da denetlenir (zamanlayıcı durduysa başka kimse bildirmez).
        app(EngineWatchdog::class)->check();
    }

    /** Sunucu tarafı yenileme isteği (başka bileşenlerden gönderilebilir). */
    #[On('monitoring-live-refresh')]
    public function refreshBoard(): void
    {
        // Yeniden çizim yeterlidir; veri `render()` içinde okunur.
    }

    public function render(): View
    {
        return view('filament.monitoring.live.board', [
            'counts' => $this->counts(),
            'attention' => $this->attention(),
            'feed' => $this->feed(),
            'pollSeconds' => self::POLL_FALLBACK_SECONDS,
            'openIncidents' => MonitoringIncident::query()->whereIn('status', [IncidentStatus::Open, IncidentStatus::Acknowledged])->count(),
        ]);
    }

    /**
     * Durum başına izleyici sayıları (şerit hücreleri ve bakım/duraklatılmış/beklemede).
     *
     * @return array<string, int>
     */
    private function counts(): array
    {
        $byState = InstallationMonitor::query()
            ->toBase()
            ->selectRaw('state, count(*) as total')
            ->groupBy('state')
            ->pluck('total', 'state');

        $counts = [];

        foreach (HealthState::cases() as $state) {
            $counts[$state->value] = (int) ($byState[$state->value] ?? 0);
        }

        return $counts;
    }

    /**
     * Sağlıksız ya da bakımdaki kurulumlar, en kötüden başlayarak.
     *
     * @return Collection<int, InstallationMonitor>
     */
    private function attention(): Collection
    {
        $states = [HealthState::Down, HealthState::Flapping, HealthState::Stale, HealthState::Degraded, HealthState::Maintenance];

        // Sınır veritabanında uygulanır: her durum kalan kontenjan kadar satır çeker, toplu kesintide yüzlerce satır belleğe alınmaz.
        $monitors = new Collection;

        foreach ($states as $state) {
            $remaining = self::ATTENTION_LIMIT - $monitors->count();

            if ($remaining <= 0) {
                break;
            }

            $monitors = $monitors->concat(
                InstallationMonitor::query()
                    ->with('installation.customer')
                    ->where('state', $state->value)
                    ->orderByDesc('state_since')
                    ->limit($remaining)
                    ->get(),
            );
        }

        return $monitors->values();
    }

    /**
     * Son durum geçişleri (yeniden eskiye).
     *
     * @return Collection<int, StateChange>
     */
    private function feed(): Collection
    {
        return StateChange::query()
            ->with('monitor.installation')
            ->orderByDesc('changed_at')
            ->orderByDesc('id')
            ->limit(self::FEED_SIZE)
            ->get();
    }
}
