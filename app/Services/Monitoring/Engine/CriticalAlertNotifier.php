<?php

namespace App\Services\Monitoring\Engine;

use App\Auth\Permission;
use App\Enums\Monitoring\AlertChannel;
use App\Events\Monitoring\GlobalOutageSuspected;
use App\Events\Monitoring\MonitoringEngineStopped;
use App\Events\Monitoring\TlsExpiryApproaching;
use App\Models\Monitoring\AlertSubscription;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * Tek bir izleyiciye ait olmayan kritik uyarıları yöneticilere panel içi bildirim olarak iletir: toplu kesinti
 * şüphesi (fren), izleme motorunun durması ve sertifika bitiş uyarısı. Katalog tabanlı kanal hattından bağımsızdır
 * (motor durmuşken bile çalışır, tek bağımlılığı veritabanı bildirimidir).
 *
 * Alıcı: `monitoring.view` izni olan etkin kullanıcılar. Sertifika uyarısında `notify_tls` kapalı bırakan
 * abonelik sahipleri atlanır.
 */
class CriticalAlertNotifier
{
    public function outageSuspected(GlobalOutageSuspected $event): void
    {
        $this->send(
            $this->staff(),
            __('monitoring_engine.critical.outage_title'),
            __('monitoring_engine.critical.outage_body', ['failed' => $event->failed, 'total' => $event->total]),
            danger: true,
        );
    }

    public function engineStopped(MonitoringEngineStopped $event): void
    {
        $this->send(
            $this->staff(),
            __('monitoring_engine.critical.stopped_title'),
            $event->cause === 'worker'
                ? __('monitoring_engine.critical.stopped_body_worker', ['queue' => (string) config('monitoring.queues.probe')])
                : __('monitoring_engine.critical.stopped_body_scheduler', ['since' => $event->lastBeatAt?->diffForHumans() ?? '-']),
            danger: true,
        );
    }

    public function tlsExpiring(TlsExpiryApproaching $event): void
    {
        // Bu uyarı panel içi (veritabanı) bildirimdir: yalnız o kanaldaki aboneliğin tercihi dikkate alınır.
        $optedOut = AlertSubscription::query()->where('channel', AlertChannel::Database->value)->where('notify_tls', false)->pluck('user_id')->unique()->all();

        $this->send(
            $this->staff()->reject(fn (User $user): bool => in_array($user->getKey(), $optedOut, true)),
            __('monitoring_engine.critical.tls_title'),
            trans_choice('monitoring_engine.critical.tls_body', $event->daysLeft, [
                'domain' => $event->monitor->installation->domain ?? $event->monitor->installation->label,
                'days' => $event->daysLeft,
                'date' => $event->expiresAt->toDateString(),
            ]),
            danger: false,
        );
    }

    /** @return Collection<int, User> */
    private function staff(): Collection
    {
        return User::query()->where('is_active', true)->get()
            ->filter(fn (User $user): bool => $user->can(Permission::MonitoringView->value))
            ->values();
    }

    /** @param  Collection<int, User>  $users */
    private function send(Collection $users, string $title, string $body, bool $danger): void
    {
        if ($users->isEmpty()) {
            return;
        }

        $notification = Notification::make()->title($title)->body($body);
        ($danger ? $notification->danger() : $notification->warning())->sendToDatabase($users, isEventDispatched: true);
    }
}
