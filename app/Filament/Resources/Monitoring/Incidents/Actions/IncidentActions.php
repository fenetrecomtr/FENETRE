<?php

namespace App\Filament\Resources\Monitoring\Incidents\Actions;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentResolveReason;
use App\Enums\Monitoring\IncidentStatus;
use App\Enums\Monitoring\IncidentUpdateKind;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\User;
use App\Services\Monitoring\Incidents\IncidentManager;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Lang;

/** Olay eylemleri (tablo satırı ve detay sayfası ortak). Yayın eylemleri `incidents.publish`, diğerleri `incidents.manage` (politika `update`) ister. */
final class IncidentActions
{
    /** Olayı kabul eder; hatırlatmalar durur. */
    public static function acknowledge(): Action
    {
        return Action::make('acknowledge')
            ->label(__('monitoring_panel.actions.acknowledge'))
            ->icon(Heroicon::OutlinedCheck)
            ->color('warning')
            ->authorize('update')
            ->visible(fn (MonitoringIncident $record): bool => $record->status === IncidentStatus::Open)
            ->action(function (MonitoringIncident $record): void {
                app(IncidentManager::class)->acknowledge($record, self::user());

                Notification::make()->success()->title(__('monitoring_panel.notifications.acknowledged'))->send();
            });
    }

    /** Güncelleme zincirine halka ekler (dahili; metin arayüz dilinde saklanır). */
    public static function addUpdate(): Action
    {
        return Action::make('addUpdate')
            ->label(__('monitoring_panel.actions.add_update'))
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->color('gray')
            ->authorize('update')
            ->modalHeading(__('monitoring_panel.actions.add_update'))
            ->schema([
                Select::make('kind')
                    ->label(__('monitoring_panel.fields.update_kind'))
                    ->options(IncidentUpdateKind::class)
                    ->default(IncidentUpdateKind::Note->value)
                    ->required()
                    ->native(false),
                Textarea::make('body')->label(__('monitoring_panel.fields.update_body'))->required()->rows(4)->maxLength(4000),
            ])
            ->action(function (MonitoringIncident $record, array $data): void {
                app(IncidentManager::class)->addUpdate(
                    $record,
                    IncidentUpdateKind::from($data['kind'] instanceof IncidentUpdateKind ? $data['kind']->value : $data['kind']),
                    [app()->getLocale() => $data['body']],
                    false,
                    self::user(),
                );

                Notification::make()->success()->title(__('monitoring_panel.notifications.update_added'))->send();
            });
    }

    /** Olayı halka açık durum sayfasında yayınlar (`incidents.publish`). Sayfada yalnız genel şablon başlığı görünür. */
    public static function publish(): Action
    {
        return Action::make('publish')
            ->label(__('monitoring_panel.actions.publish'))
            ->icon(Heroicon::OutlinedGlobeAlt)
            ->color('info')
            ->authorize('publish')
            ->visible(fn (MonitoringIncident $record): bool => ! $record->is_public)
            ->requiresConfirmation()
            ->modalDescription(__('monitoring_panel.actions.publish_description'))
            ->action(function (MonitoringIncident $record): void {
                app(IncidentManager::class)->setPublic($record, true);

                Notification::make()->success()->title(__('monitoring_panel.notifications.published'))->send();
            });
    }

    /** Olayı halka açık sayfadan kaldırır; güncellemelerin yayın bayrakları değişmez. */
    public static function unpublish(): Action
    {
        return Action::make('unpublish')
            ->label(__('monitoring_panel.actions.unpublish'))
            ->icon(Heroicon::OutlinedEyeSlash)
            ->color('gray')
            ->authorize('publish')
            ->visible(fn (MonitoringIncident $record): bool => $record->is_public)
            ->requiresConfirmation()
            ->action(function (MonitoringIncident $record): void {
                app(IncidentManager::class)->setPublic($record, false);

                Notification::make()->success()->title(__('monitoring_panel.notifications.unpublished'))->send();
            });
    }

    /**
     * Halka açık güncelleme: metin desteklenen TÜM dillerde zorunludur (sayfa her dilde tam görünür).
     * Yayınlanmamış olay otomatik yayınlanır, çünkü görünmeyen olaya halka açık güncelleme anlamsızdır.
     */
    public static function addPublicUpdate(): Action
    {
        $locales = array_keys((array) config('locales.supported'));

        return Action::make('addPublicUpdate')
            ->label(__('monitoring_panel.actions.add_public_update'))
            ->icon(Heroicon::OutlinedMegaphone)
            ->color('info')
            ->authorize('publish')
            ->modalHeading(__('monitoring_panel.actions.add_public_update'))
            ->modalDescription(__('monitoring_panel.actions.public_update_description'))
            ->schema([
                Select::make('kind')
                    ->label(__('monitoring_panel.fields.update_kind'))
                    ->options(IncidentUpdateKind::class)
                    ->default(IncidentUpdateKind::Investigating->value)
                    ->required()
                    ->native(false),
                ...array_map(fn (string $locale): Textarea => Textarea::make('body_'.$locale)
                    ->label(__('monitoring_panel.fields.update_body').' ('.strtoupper($locale).')')
                    ->required()->rows(3)->maxLength(2000), $locales),
            ])
            ->action(function (MonitoringIncident $record, array $data) use ($locales): void {
                $manager = app(IncidentManager::class);
                $body = [];

                foreach ($locales as $locale) {
                    $body[$locale] = (string) $data['body_'.$locale];
                }

                $manager->addUpdate(
                    $record,
                    IncidentUpdateKind::from($data['kind'] instanceof IncidentUpdateKind ? $data['kind']->value : $data['kind']),
                    $body,
                    true,
                    self::user(),
                );

                if (! $record->is_public) {
                    $manager->setPublic($record, true);
                }

                Notification::make()->success()->title(__('monitoring_panel.notifications.public_update_added'))->send();
            });
    }

    /** Olayı elle çözer (not zorunlu). İzleyici hâlâ sağlıksızsa uyarır: durum düzelene kadar yeni olay açılır. */
    public static function resolve(): Action
    {
        return Action::make('resolveManually')
            ->label(__('monitoring_panel.actions.resolve'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->authorize('update')
            ->visible(fn (MonitoringIncident $record): bool => $record->isActive())
            ->modalHeading(__('monitoring_panel.actions.resolve'))
            ->modalDescription(fn (MonitoringIncident $record): ?string => self::stillUnhealthy($record) ? Lang::string('monitoring_panel.actions.resolve_warning') : null)
            ->schema([
                Textarea::make('note')->label(__('monitoring_panel.fields.resolve_note'))->required()->rows(3)->maxLength(2000),
            ])
            ->action(function (MonitoringIncident $record, array $data): void {
                $manager = app(IncidentManager::class);
                $manager->addUpdate($record, IncidentUpdateKind::Resolved, [app()->getLocale() => $data['note']], false, self::user());
                $manager->resolve($record, IncidentResolveReason::Manual, self::user());

                Notification::make()->success()->title(__('monitoring_panel.notifications.resolved'))->send();
            });
    }

    private static function stillUnhealthy(MonitoringIncident $incident): bool
    {
        return $incident->monitor?->state instanceof HealthState && $incident->monitor->state->isUnhealthy();
    }

    private static function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}
