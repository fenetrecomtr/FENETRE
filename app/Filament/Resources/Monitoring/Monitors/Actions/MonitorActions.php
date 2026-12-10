<?php

namespace App\Filament\Resources\Monitoring\Monitors\Actions;

use App\Auth\Permission;
use App\Enums\Monitoring\ProbeOutcome;
use App\Filament\Support\PanelUser;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MaintenanceWindow;
use App\Models\User;
use App\Services\Monitoring\Core\MonitorLifecycle;
use App\Services\Monitoring\Engine\MonitorChecker;
use App\Services\Monitoring\Incidents\IncidentManager;
use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

/**
 * İzleyici eylemleri: tablo satırı ve detay sayfası aynı tanımları kullanır. Her eylem `update` yeteneğine
 * (yani `monitoring.manage`) bağlıdır; iş mantığı servislerdedir, burada yalnızca arayüz akışı vardır.
 */
final class MonitorActions
{
    /** "Şimdi Kontrol Et" arası en az bekleme (saniye): panelden izleyiciyi yormayı önler. */
    private const CHECK_COOLDOWN_SECONDS = 10;

    /** Bakıma alma süresi seçenekleri (dakika). */
    private const MAINTENANCE_MINUTES = [30, 60, 120, 240, 480, 1440];

    /** Denetimi hemen çalıştırır, sonucu bildirim olarak gösterir. */
    public static function checkNow(): Action
    {
        return Action::make('checkNow')
            ->label(__('monitoring_panel.actions.check_now'))
            ->icon(Heroicon::OutlinedBolt)
            ->color('primary')
            ->authorize('update')
            ->visible(fn (InstallationMonitor $record): bool => $record->is_enabled && ! $record->trashed())
            ->action(function (InstallationMonitor $record): void {
                $key = 'monitoring:check-now:'.$record->getKey();

                if (! $record->probe_enabled) {
                    Notification::make()->warning()->title(__('monitoring_panel.notifications.probe_disabled'))->send();

                    return;
                }

                if (RateLimiter::tooManyAttempts($key, 1)) {
                    Notification::make()->warning()
                        ->title(__('monitoring_panel.notifications.check_throttled', ['seconds' => RateLimiter::availableIn($key)]))
                        ->send();

                    return;
                }

                if (! self::consumeUserQuota(1)) {
                    Notification::make()->warning()->title(__('monitoring_panel.notifications.check_user_throttled'))->send();

                    return;
                }

                RateLimiter::hit($key, self::CHECK_COOLDOWN_SECONDS);

                $result = app(MonitorChecker::class)->checkNow($record);
                $record->refresh();

                $notification = Notification::make()
                    ->title(__('monitoring_panel.notifications.check_done', ['state' => $record->state->getLabel()]))
                    ->body(self::resultBody($result->outcome, $result->latencyMs, $result->httpStatus, $result->failure?->value));

                ($result->outcome === ProbeOutcome::Fail ? $notification->danger() : $notification->success())->send();
            });
    }

    /**
     * Kullanıcı başına dakikalık "şimdi denetle" kotasından `$count` hak harcar; kota yetmezse hiçbir şey harcamaz.
     * Sınır `monitoring.manual_probe_per_minute` ayarındadır (varsayılan 20).
     */
    public static function consumeUserQuota(int $count): bool
    {
        $key = 'monitoring:check-user:'.(PanelUser::id() ?? 'guest');
        $max = (int) config('monitoring.manual_probe_per_minute', 20);

        if ($count < 1 || RateLimiter::attempts($key) + $count > $max) {
            return $count < 1;
        }

        RateLimiter::increment($key, 60, $count);

        return true;
    }

    /** İzleyiciyi duraklatır; sebep isteğe bağlıdır. */
    public static function pause(): Action
    {
        return Action::make('pause')
            ->label(__('monitoring_panel.actions.pause'))
            ->icon(Heroicon::OutlinedPauseCircle)
            ->color('gray')
            ->authorize('update')
            ->visible(fn (InstallationMonitor $record): bool => $record->is_enabled && ! $record->trashed())
            ->requiresConfirmation()
            ->modalHeading(__('monitoring_panel.actions.pause_heading'))
            ->modalDescription(__('monitoring_panel.actions.pause_description'))
            ->schema([
                TextInput::make('reason')->label(__('monitoring_panel.fields.disabled_reason'))->maxLength(120),
            ])
            ->action(function (InstallationMonitor $record, array $data): void {
                app(MonitorLifecycle::class)->pause($record, $data['reason'] ?? null);

                Notification::make()->success()->title(__('monitoring_panel.notifications.paused'))->send();
            });
    }

    /** Duraklatılmış izleyiciyi sürdürür. */
    public static function resume(): Action
    {
        return Action::make('resume')
            ->label(__('monitoring_panel.actions.resume'))
            ->icon(Heroicon::OutlinedPlayCircle)
            ->color('success')
            ->authorize('update')
            ->visible(fn (InstallationMonitor $record): bool => ! $record->is_enabled && ! $record->trashed())
            ->action(function (InstallationMonitor $record): void {
                app(MonitorLifecycle::class)->resume($record);

                Notification::make()->success()->title(__('monitoring_panel.notifications.resumed'))->send();
            });
    }

    /** İzleyiciyi seçilen süre kadar tek seferlik bir bakım penceresine alır. */
    public static function putInMaintenance(): Action
    {
        return Action::make('putInMaintenance')
            ->label(__('monitoring_panel.actions.maintenance'))
            ->icon(Heroicon::OutlinedWrenchScrewdriver)
            ->color('gray')
            // Bakım penceresi oluşturmak pencere yönetim iznidir; yalnız izleyici güncelleme izni yetmez.
            ->authorize(fn (InstallationMonitor $record): bool => Gate::allows('update', $record) && Gate::allows('create', MaintenanceWindow::class))
            ->visible(fn (InstallationMonitor $record): bool => $record->is_enabled && ! $record->trashed())
            ->modalHeading(__('monitoring_panel.actions.maintenance_heading'))
            ->schema([
                Select::make('minutes')
                    ->label(__('monitoring_panel.fields.duration'))
                    ->options(fn (): array => collect(self::MAINTENANCE_MINUTES)->mapWithKeys(
                        fn (int $minutes): array => [$minutes => __('monitoring_panel.duration_minutes', ['count' => $minutes])],
                    )->all())
                    ->default(60)
                    ->required()
                    ->native(false),
            ])
            ->action(function (InstallationMonitor $record, array $data): void {
                app(MonitorLifecycle::class)->putInMaintenance($record, (int) $data['minutes']);

                Notification::make()->success()->title(__('monitoring_panel.notifications.maintenance_started'))->send();
            });
    }

    /** Elle olay açar (izleyicinin açık olayı varsa mevcut olay kullanılır). */
    public static function openIncident(): Action
    {
        return Action::make('openIncident')
            ->label(__('monitoring_panel.actions.open_incident'))
            ->icon(Heroicon::OutlinedBellAlert)
            ->color('danger')
            // Olay açmak olay iznidir (Destek rolü izleyiciyi yönetemese de olay açabilir).
            ->authorize(fn (): bool => (bool) PanelUser::find()?->can(Permission::IncidentsManage->value))
            ->modalHeading(__('monitoring_panel.actions.open_incident'))
            ->schema([
                Textarea::make('note')->label(__('monitoring_panel.fields.incident_note'))->rows(3)->maxLength(2000),
            ])
            ->action(function (InstallationMonitor $record, array $data): void {
                $user = PanelUser::find();
                $note = filled($data['note'] ?? null) ? [app()->getLocale() => $data['note']] : [];
                app(IncidentManager::class)->openManual($record, $user instanceof User ? $user : null, $note);

                Notification::make()->success()->title(__('monitoring_panel.notifications.incident_opened'))->send();
            });
    }

    /**
     * Yeni bir heartbeat anahtarı üretir ve YALNIZ bir kez gösterir (veritabanında yalnız özeti saklanır).
     * Kritik: parola doğrulaması ister. Özellik ortam ayarıyla kapalıysa eylem görünmez.
     */
    public static function heartbeatKey(): Action
    {
        return Action::make('heartbeatKey')
            ->label(__('monitoring_panel.actions.heartbeat_key'))
            ->icon(Heroicon::OutlinedKey)
            ->color('gray')
            ->authorize('manageHeartbeatToken')
            ->visible(fn (): bool => (bool) config('monitoring.heartbeat.enabled'))
            ->requiresConfirmation()
            ->modalHeading(__('monitoring_panel.actions.heartbeat_key'))
            ->modalDescription(__('monitoring_panel.actions.heartbeat_key_description'))
            ->schema(fn (): array => SudoMode::fields())
            ->action(function (InstallationMonitor $record, array $data): void {
                Gate::authorize('manageHeartbeatToken', $record);

                if (! SudoMode::verify($data)) {
                    return;
                }

                $token = app(MonitorLifecycle::class)->issueHeartbeatToken($record);

                Notification::make()->success()->persistent()
                    ->title(__('monitoring_panel.notifications.heartbeat_created'))
                    ->body($token)
                    ->send();
            });
    }

    /** İzleyiciyi siler (yumuşak silme); açık olay kapatılır. Kritik: parola doğrulaması ister. */
    public static function delete(): Action
    {
        return Action::make('deleteMonitor')
            ->label(__('monitoring_panel.actions.delete'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->authorize('delete')
            ->visible(fn (InstallationMonitor $record): bool => ! $record->trashed())
            ->requiresConfirmation()
            ->modalDescription(__('monitoring_panel.actions.delete_description'))
            ->schema(fn (): array => SudoMode::fields())
            ->action(function (InstallationMonitor $record, array $data): void {
                Gate::authorize('delete', $record);

                if (! SudoMode::verify($data)) {
                    return;
                }

                app(MonitorLifecycle::class)->delete($record, PanelUser::find());

                Notification::make()->success()->title(__('monitoring_panel.notifications.deleted'))->send();
            });
    }

    /** Silinmiş izleyiciyi geri getirir. Kritik: parola doğrulaması ister. */
    public static function restore(): Action
    {
        return Action::make('restoreMonitor')
            ->label(__('monitoring_panel.actions.restore'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->authorize('restore')
            ->visible(fn (InstallationMonitor $record): bool => $record->trashed())
            ->requiresConfirmation()
            ->schema(fn (): array => SudoMode::fields())
            ->action(function (InstallationMonitor $record, array $data): void {
                Gate::authorize('restore', $record);

                if (! SudoMode::verify($data)) {
                    return;
                }

                $record->restore();

                Notification::make()->success()->title(__('monitoring_panel.notifications.restored'))->send();
            });
    }

    /** Denetim sonucunun tek satırlık özeti: sonuç, HTTP kodu, gecikme, hata kodu. */
    private static function resultBody(ProbeOutcome $outcome, ?int $latencyMs, ?int $httpStatus, ?string $failure): string
    {
        return collect([
            __('monitoring.outcomes.'.$outcome->value),
            $httpStatus !== null ? 'HTTP '.$httpStatus : null,
            $latencyMs !== null ? $latencyMs.' ms' : null,
            $failure !== null ? __('monitoring.failure_codes.'.$failure) : null,
        ])->filter()->implode(' · ');
    }
}
