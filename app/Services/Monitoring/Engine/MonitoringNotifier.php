<?php

namespace App\Services\Monitoring\Engine;

use App\Auth\Permission;
use App\Enums\Comms\NotificationEvent;
use App\Enums\Monitoring\AlertChannel;
use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\ProbeOutcome;
use App\Enums\Monitoring\StateReason;
use App\Events\Monitoring\MonitorStateChanged;
use App\Models\Monitoring\AlertSubscription;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\Monitoring\ProbeResult;
use App\Models\User;
use App\Services\Comms\DispatchResult;
use App\Services\Comms\LocalizedLabels;
use App\Services\Comms\NotificationDispatcher;
use App\Services\Monitoring\Core\ThresholdsResolver;
use App\Services\Monitoring\Maintenance\MaintenanceWindowService;
use App\Support\Monitoring\MaintenanceOccurrence;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * İzleme bildirimlerinin ince sarmalayıcısı: hangi durum değişiminin hangi katalog olayına karşılık geldiğini,
 * kimin alacağını (uyarı abonelikleri) ve ne zaman susacağını (bakım, kapalı izleyici) belirler.
 * Kanal, tercih, şablon ve fırtına bastırma mantığı `NotificationDispatcher`'dadır; burada kopyalanmaz.
 *
 * Dalgalı izleyicide tek tek Kapalı/Çalışıyor bildirimi gitmez: görünen durum "dalgalı" kaldığı sürece
 * değişim olmaz, yalnız "dalgalı başladı" ve (durum değişince) dalgalının bittiği bildirilir.
 */
class MonitoringNotifier
{
    /**
     * Toplu hatırlatma turunda (`remindMany`) bir kez yüklenen ortak veri: sürmekte olan bakım gerçekleşmeleri, abonelikler
     * ve yetkili yöneticiler. Tur dışında null kalır; böylece tek tek çağrılarda ve uzun ömürlü işçilerde bayat veri tutulmaz.
     *
     * @var array{maintenance: Collection<int, MaintenanceOccurrence>, subscriptions: Collection<array-key, Collection<int, AlertSubscription>>, users: Collection<int, User>}|null
     */
    private ?array $sweep = null;

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
        private readonly MaintenanceWindowService $maintenance,
        private readonly ThresholdsResolver $thresholds,
    ) {}

    /** Görünen durum değişimini ilgili olaya çevirip gönderir; bildirim gerekmiyorsa null. */
    public function stateChanged(MonitorStateChanged $change): ?DispatchResult
    {
        $event = $this->eventFor($change);

        if ($event === null || ! $this->mayNotify($change->monitor, $change->at)) {
            return null;
        }

        $result = $this->send($event, $change->monitor, $change->to, $change->reason, $change->at, $change->incident);

        if ($result !== null && $change->incident !== null && $change->to->isUnhealthy()) {
            $this->markNotified($change->incident, $change->to, $change->at);
        }

        return $result;
    }

    /**
     * Olay listesi için hatırlatma turu: bakım pencereleri, abonelikler ve yetkili yöneticiler tur başına bir kez
     * yüklenir (olay başına yeniden sorgulanmaz); izleyici ve kurulum ilişkileri toplu yüklenir.
     *
     * @param  EloquentCollection<int, MonitoringIncident>  $incidents
     * @param  callable(MonitoringIncident): bool  $due  Hatırlatma vakti gelen olayları seçer.
     * @return int Gönderilen hatırlatma sayısı
     */
    public function remindMany(EloquentCollection $incidents, CarbonImmutable $now, callable $due): int
    {
        $incidents = $incidents->filter($due)->values();

        if ($incidents->isEmpty()) {
            return 0;
        }

        $incidents->load('monitor.installation');

        $this->sweep = [
            'maintenance' => $this->maintenance->activeOccurrences($now),
            'subscriptions' => AlertSubscription::query()->get()->toBase()->groupBy('user_id'),
            'users' => $this->monitoringUsers(),
        ];

        try {
            return $incidents->filter(fn (MonitoringIncident $incident): bool => $this->remind($incident, $now) !== null)->count();
        } finally {
            $this->sweep = null;
        }
    }

    /** Açık ve kabul edilmemiş olay için hatırlatma gönderir. */
    public function remind(MonitoringIncident $incident, CarbonImmutable $now): ?DispatchResult
    {
        $monitor = $incident->loadMissing('monitor.installation')->monitor;

        if ($monitor === null || ! $monitor->state->isUnhealthy() || ! $this->mayNotify($monitor, $now)) {
            return null;
        }

        $event = $monitor->state === HealthState::Stale ? NotificationEvent::MonitoringInstallationStale : NotificationEvent::MonitoringInstallationDown;
        $result = $this->send($event, $monitor, $monitor->state, $monitor->state_reason ?? StateReason::NoSignal, $monitor->state_since ?? $now, $incident, repeat: true);

        $this->markNotified($incident, $monitor->state, $now);

        return $result;
    }

    private function eventFor(MonitorStateChanged $change): ?NotificationEvent
    {
        if ($change->isLostContact()) {
            return NotificationEvent::MonitoringInstallationDown;
        }

        return match ($change->to) {
            HealthState::Down => NotificationEvent::MonitoringInstallationDown,
            HealthState::Degraded => NotificationEvent::MonitoringInstallationDegraded,
            HealthState::Stale => NotificationEvent::MonitoringInstallationStale,
            HealthState::Flapping => NotificationEvent::MonitoringInstallationFlapping,
            HealthState::Up => $change->from?->isUnhealthy() === true ? NotificationEvent::MonitoringInstallationRecovered : null,
            default => null,
        };
    }

    private function mayNotify(InstallationMonitor $monitor, CarbonImmutable $at): bool
    {
        if (! $monitor->notifications_enabled) {
            return false;
        }

        if ($this->sweep !== null) {
            return ! $this->maintenance->isCoveredBy($this->sweep['maintenance']->filter(fn (MaintenanceOccurrence $occurrence): bool => $occurrence->window->suppress_notifications), $monitor);
        }

        return ! $this->maintenance->suppressesNotifications($monitor, $at);
    }

    private function send(NotificationEvent $event, InstallationMonitor $monitor, HealthState $state, StateReason $reason, CarbonImmutable $since, ?MonitoringIncident $incident, bool $repeat = false): ?DispatchResult
    {
        $groups = $this->recipientGroups($event, $state, $reason);

        if ($groups === []) {
            return null;
        }

        $installation = $monitor->installation;
        $data = [
            'installation.name' => $installation->label,
            'installation.domain' => $installation->domain ?? '',
            'since' => $since,
            'last_seen_at' => $monitor->last_signal_at,
            'reason' => new LocalizedLabels([$reason]),
            'transitions' => $this->transitions($monitor),
            'duration' => $incident?->resolved_at !== null ? $this->duration((int) $incident->duration_seconds) : $this->duration((int) $since->diffInSeconds(now(), true)),
        ];
        $dedupe = 'monitor:'.$monitor->public_id.':'.$state->value.':'.$since->getTimestamp().($repeat ? ':'.$incident?->notification_count : '');
        $combined = new DispatchResult;

        foreach ($groups as $group) {
            $context = ['subject' => $installation, 'recipients' => $group['users'], 'dedupe' => $dedupe, 'data' => $data];

            // Abonelik kanalı seçtiyse yalnız o kanallara gider; seçim yoksa katalog varsayılanları geçerlidir.
            if ($group['channels'] !== null) {
                $context['channels'] = $group['channels'];
            }

            $result = $this->dispatcher->dispatch($event, $context);
            $combined = new DispatchResult(
                $combined->recipients + $result->recipients,
                $combined->notified + $result->notified,
                [...$combined->messages, ...$result->messages],
                [...$combined->denied, ...$result->denied],
                $combined->throttled + $result->throttled,
                $combined->failed || $result->failed,
            );
        }

        return $combined;
    }

    /**
     * Alıcıları kanal kümesine göre gruplar. Aboneliği olmayan yönetici varsayılanı (tüm olaylar, katalog
     * kanalları) alır; abonelik varsa yalnız kuralı olayı geçiren satırların kanalları kullanılır (`database`
     * satırı panel içi + canlı yayın, `mail` satırı e-posta). Alıcılar tek sorguda yüklenir.
     *
     * @return list<array{users: list<User>, channels: list<string>|null}>
     */
    private function recipientGroups(NotificationEvent $event, HealthState $state, StateReason $reason): array
    {
        $subscriptions = $this->sweep['subscriptions'] ?? AlertSubscription::query()->get()->toBase()->groupBy('user_id');
        $users = $this->sweep['users'] ?? $this->monitoringUsers();
        $groups = [];

        foreach ($users as $user) {
            $rows = $subscriptions->get($user->getKey());
            $channels = null;

            if ($rows !== null) {
                $accepted = $rows->filter(fn (AlertSubscription $row): bool => $this->accepts($row, $event, $state, $reason));

                if ($accepted->isEmpty()) {
                    continue;
                }

                $channels = array_values($accepted->flatMap(fn (AlertSubscription $row): array => $row->channel === AlertChannel::Mail ? ['mail'] : ['database', 'broadcast'])->unique()->sort()->all());
            }

            $key = $channels === null ? '*' : implode(',', $channels);
            $groups[$key]['channels'] = $channels;
            $groups[$key]['users'][] = $user;
        }

        return array_values($groups);
    }

    /** @return Collection<int, User> İzleme görüntüleme yetkisi olan etkin yöneticiler. */
    private function monitoringUsers(): Collection
    {
        return User::query()->where('is_active', true)->get()
            ->filter(fn (User $user): bool => $user->can(Permission::MonitoringView->value));
    }

    /** Tek abonelik satırının kuralı: en düşük durum + olay türü seçenekleri. */
    private function accepts(AlertSubscription $row, NotificationEvent $event, HealthState $state, StateReason $reason): bool
    {
        return match (true) {
            $event === NotificationEvent::MonitoringInstallationRecovered => $row->notify_recovery,
            $event === NotificationEvent::MonitoringInstallationFlapping => $row->notify_flapping,
            $event === NotificationEvent::MonitoringInstallationStale => $row->notify_stale,
            $reason === StateReason::TlsExpiring => $row->notify_tls,
            default => $state->severityRank() >= $row->min_state->severityRank(),
        };
    }

    private function markNotified(MonitoringIncident $incident, HealthState $state, CarbonImmutable $at): void
    {
        $incident->forceFill([
            'last_notified_at' => $at,
            'last_notified_state' => $state->value,
            'notification_count' => $incident->notification_count + 1,
        ])->save();
    }

    /** Son pencerede denetim sonucunun kaç kez değiştiği (dalgalı bildirimi için). */
    private function transitions(InstallationMonitor $monitor): int
    {
        $window = $this->thresholds->for($monitor)->flapWindow;

        $outcomes = ProbeResult::query()
            ->where('monitor_id', $monitor->getKey())
            ->where('in_maintenance', false)
            ->orderByDesc('checked_at')
            ->orderByDesc('id')
            ->limit($window)
            ->get(['id', 'outcome'])
            ->map(fn (ProbeResult $row): bool => $row->outcome === ProbeOutcome::Fail)
            ->values();

        return $outcomes->skip(1)->filter(fn (bool $failed, int $index): bool => $failed !== $outcomes[$index - 1])->count();
    }

    private function duration(int $seconds): string
    {
        return CarbonInterval::seconds($seconds)->locale(app()->getLocale())->cascade()->forHumans(['parts' => 2, 'short' => false]);
    }
}
