<?php

namespace App\Filament\Resources\Monitoring\MaintenanceWindows\Tables;

use App\Enums\Monitoring\MaintenanceRecurrence;
use App\Filament\Resources\Monitoring\MaintenanceWindows\MaintenanceWindowResource;
use App\Models\Monitoring\MaintenanceWindow;
use App\Services\Monitoring\Core\MaintenanceCalendar;
use App\Services\Monitoring\Maintenance\MaintenanceWindowService;
use App\Support\Monitoring\MaintenanceOccurrence;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Bakım penceresi listesi: kapsam, sonraki gerçekleşme, süre, tekrar ve durum. */
class MaintenanceWindowsTable
{
    /** Sonraki gerçekleşme aranırken ileriye bakılan gün sayısı. */
    private const LOOKAHEAD_DAYS = 400;

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('monitors'))
            ->columns([
                TextColumn::make('title')->label(__('monitoring_panel.fields.title'))->searchable()->sortable()->weight('medium'),
                TextColumn::make('scope')
                    ->label(__('monitoring_panel.fields.scope'))
                    ->state(fn (MaintenanceWindow $record): string => $record->applies_to_all
                        ? __('monitoring_panel.scope.all')
                        : __('monitoring_panel.scope.selected', ['count' => $record->monitors_count])),
                TextColumn::make('next')
                    ->label(__('monitoring_panel.fields.next_occurrence'))
                    ->state(fn (MaintenanceWindow $record): ?string => self::nextOccurrence($record)?->start->setTimezone($record->timezone)->isoFormat('LLL'))
                    ->placeholder('—'),
                TextColumn::make('duration_minutes')->label(__('monitoring_panel.fields.duration'))->suffix(' '.__('monitoring_panel.units.minutes'))->sortable(),
                TextColumn::make('recurrence')->label(__('monitoring_panel.fields.recurrence'))->badge()->color('gray'),
                TextColumn::make('status')
                    ->label(__('monitoring_panel.fields.status'))
                    ->badge()
                    ->state(fn (MaintenanceWindow $record): string => self::statusOf($record)['label'])
                    ->color(fn (MaintenanceWindow $record): string => self::statusOf($record)['color'])
                    ->icon(fn (MaintenanceWindow $record): Heroicon => self::statusOf($record)['icon']),
            ])
            ->defaultSort('starts_at', 'desc')
            ->filters([
                SelectFilter::make('recurrence')->label(__('monitoring_panel.fields.recurrence'))->options(MaintenanceRecurrence::class),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                ActionGroup::make([
                    self::endNow(),
                    self::cancel(),
                    self::duplicate(),
                ]),
            ])
            ->emptyStateHeading(__('monitoring_panel.empty.maintenance'))
            ->emptyStateIcon(Heroicon::OutlinedWrenchScrewdriver);
    }

    /** Pencerenin şu andan sonra biten ilk gerçekleşmesi (devam eden dahil); yoksa null. */
    public static function nextOccurrence(MaintenanceWindow $window): ?MaintenanceOccurrence
    {
        if (! $window->is_active || $window->cancelled_at !== null) {
            return null;
        }

        $now = CarbonImmutable::now();

        return app(MaintenanceCalendar::class)->occurrencesBetween($window, $now, $now->addDays(self::LOOKAHEAD_DAYS))[0] ?? null;
    }

    /**
     * Pencerenin görünen durumu: planlı, devam ediyor, bitti ya da iptal.
     *
     * @return array{key: string, label: string, color: string, icon: Heroicon}
     */
    public static function statusOf(MaintenanceWindow $window): array
    {
        if (! $window->is_active || $window->cancelled_at !== null) {
            return self::status('cancelled', 'gray', Heroicon::OutlinedXCircle);
        }

        $next = self::nextOccurrence($window);

        return match (true) {
            $next === null => self::status('ended', 'gray', Heroicon::OutlinedCheckCircle),
            $next->isActiveAt(CarbonImmutable::now()) => self::status('ongoing', 'primary', Heroicon::OutlinedWrenchScrewdriver),
            default => self::status('planned', 'info', Heroicon::OutlinedCalendarDays),
        };
    }

    /** @return array{key: string, label: string, color: string, icon: Heroicon} */
    private static function status(string $key, string $color, Heroicon $icon): array
    {
        return ['key' => $key, 'label' => __('monitoring_panel.maintenance.statuses.'.$key), 'color' => $color, 'icon' => $icon];
    }

    /** Devam eden tek seferlik pencereyi erken bitirir: süre geçen zamana kısaltılır, kayıt silinmez. */
    private static function endNow(): Action
    {
        return Action::make('endNow')
            ->label(__('monitoring_panel.actions.end_now'))
            ->icon(Heroicon::OutlinedStopCircle)
            ->authorize('update')
            ->visible(fn (MaintenanceWindow $record): bool => $record->recurrence === MaintenanceRecurrence::None && self::statusOf($record)['key'] === 'ongoing')
            ->requiresConfirmation()
            ->action(function (MaintenanceWindow $record): void {
                $record->update(['duration_minutes' => max(1, (int) ceil($record->starts_at->diffInSeconds(now()) / 60))]);

                Notification::make()->success()->title(__('monitoring_panel.notifications.window_ended'))->send();
            });
    }

    private static function cancel(): Action
    {
        return Action::make('cancelWindow')
            ->label(__('monitoring_panel.actions.cancel_window'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->authorize('update')
            ->visible(fn (MaintenanceWindow $record): bool => $record->is_active && $record->cancelled_at === null)
            ->requiresConfirmation()
            ->action(function (MaintenanceWindow $record): void {
                app(MaintenanceWindowService::class)->cancel($record, auth()->user());

                Notification::make()->success()->title(__('monitoring_panel.notifications.window_cancelled'))->send();
            });
    }

    /** Pencerenin kopyasını (aynı kapsam ve ayar) yeni bir kayıt olarak oluşturur; tarih sonradan düzenlenir. */
    private static function duplicate(): Action
    {
        return Action::make('duplicateWindow')
            ->label(__('monitoring_panel.actions.duplicate'))
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->authorize('create')
            ->action(function (MaintenanceWindow $record) {
                $copy = $record->replicate(['public_id', 'cancelled_at', 'created_by', 'updated_by']);
                $copy->title = __('monitoring_panel.maintenance.copy_title', ['title' => $record->title]);
                $copy->is_active = true;
                $copy->starts_at = CarbonImmutable::now()->addDay();
                $copy->save();
                $copy->monitors()->sync($record->monitors->modelKeys());

                Notification::make()->success()->title(__('monitoring_panel.notifications.window_duplicated'))->send();

                return redirect(MaintenanceWindowResource::getUrl('edit', ['record' => $copy]));
            });
    }
}
