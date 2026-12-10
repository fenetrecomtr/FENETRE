<?php

namespace App\Filament\Resources\Monitoring\MaintenanceWindows\Tables;

use App\Enums\Monitoring\MaintenanceRecurrence;
use App\Filament\Resources\Monitoring\MaintenanceWindows\MaintenanceWindowResource;
use App\Filament\Support\PanelUser;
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
use WeakMap;

/** Bakım penceresi listesi: kapsam, sonraki gerçekleşme, süre, tekrar ve durum. */
class MaintenanceWindowsTable
{
    /** Sonraki gerçekleşme aranırken ileriye bakılan gün sayısı. */
    private const LOOKAHEAD_DAYS = 400;

    /** @var WeakMap<MaintenanceWindow, array{fingerprint: string, next: ?MaintenanceOccurrence}>|null Kayıt başına sonraki gerçekleşme önbelleği. */
    private static ?WeakMap $occurrences = null;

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
                        : trans_choice('monitoring_panel.scope.selected', (int) $record->monitors_count)),
                TextColumn::make('next')
                    ->label(__('monitoring_panel.fields.next_occurrence'))
                    ->state(fn (MaintenanceWindow $record): ?string => self::nextOccurrence($record)?->start->setTimezone($record->timezone)->isoFormat('LLL'))
                    ->placeholder('—'),
                TextColumn::make('duration_minutes')->label(__('monitoring_panel.fields.duration'))->suffix(' '.__('monitoring_panel.units.minutes'))->sortable(),
                TextColumn::make('recurrence')->label(__('monitoring_panel.fields.recurrence'))->badge()->color('gray'),
                TextColumn::make('status')
                    ->label(__('monitoring_panel.fields.status'))
                    ->badge()
                    // Takvim hesabı pahalı olduğundan durum kayıt başına bir kez (anahtar olarak) hesaplanır; etiket, renk ve ikon ondan türer.
                    ->state(fn (MaintenanceWindow $record): string => self::statusKey($record))
                    ->formatStateUsing(fn (string $state): string => self::status($state)['label'])
                    ->color(fn (string $state): string => self::status($state)['color'])
                    ->icon(fn (string $state): Heroicon => self::status($state)['icon']),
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

    /**
     * Pencerenin şu andan sonra biten ilk gerçekleşmesi (devam eden dahil); yoksa null.
     *
     * Takvim hesabı pahalıdır (400 günlük ileri bakış) ve aynı kayıt için "sonraki" sütunu, durum ve eylem görünürlüğünde
     * tekrar sorulur; bu yüzden sonuç kayıt örneği başına bellekte tutulur. Kaydın alanları değişirse (örn. eylem sonrası)
     * parmak izi uyuşmaz ve yeniden hesaplanır.
     */
    public static function nextOccurrence(MaintenanceWindow $window): ?MaintenanceOccurrence
    {
        if (! $window->is_active || $window->cancelled_at !== null) {
            return null;
        }

        self::$occurrences ??= new WeakMap;
        $fingerprint = md5(json_encode($window->getAttributes(), JSON_THROW_ON_ERROR));

        if ((self::$occurrences[$window]['fingerprint'] ?? null) !== $fingerprint) {
            $now = CarbonImmutable::now();

            self::$occurrences[$window] = [
                'fingerprint' => $fingerprint,
                'next' => app(MaintenanceCalendar::class)->occurrencesBetween($window, $now, $now->addDays(self::LOOKAHEAD_DAYS))[0] ?? null,
            ];
        }

        return self::$occurrences[$window]['next'];
    }

    /**
     * Pencerenin görünen durumu: planlı, devam ediyor, bitti ya da iptal.
     *
     * @return array{key: string, label: string, color: string, icon: Heroicon}
     */
    public static function statusOf(MaintenanceWindow $window): array
    {
        return self::status(self::statusKey($window));
    }

    /** Durum anahtarı (`cancelled`, `ended`, `ongoing`, `planned`); sonraki gerçekleşme tek seferde hesaplanır. */
    public static function statusKey(MaintenanceWindow $window): string
    {
        if (! $window->is_active || $window->cancelled_at !== null) {
            return 'cancelled';
        }

        $next = self::nextOccurrence($window);

        return match (true) {
            $next === null => 'ended',
            $next->isActiveAt(CarbonImmutable::now()) => 'ongoing',
            default => 'planned',
        };
    }

    /** @return array{key: string, label: string, color: string, icon: Heroicon} */
    private static function status(string $key): array
    {
        [$color, $icon] = match ($key) {
            'ongoing' => ['primary', Heroicon::OutlinedWrenchScrewdriver],
            'planned' => ['info', Heroicon::OutlinedCalendarDays],
            'ended' => ['gray', Heroicon::OutlinedCheckCircle],
            default => ['gray', Heroicon::OutlinedXCircle],
        };

        return ['key' => $key, 'label' => __('monitoring_panel.maintenance.statuses.'.$key), 'color' => $color, 'icon' => $icon];
    }

    /** Devam eden tek seferlik pencereyi erken bitirir: süre geçen zamana kısaltılır, kayıt silinmez. */
    private static function endNow(): Action
    {
        return Action::make('endNow')
            ->label(__('monitoring_panel.actions.end_now'))
            ->icon(Heroicon::OutlinedStopCircle)
            ->authorize('update')
            ->visible(fn (MaintenanceWindow $record): bool => $record->recurrence === MaintenanceRecurrence::None && self::statusKey($record) === 'ongoing')
            ->requiresConfirmation()
            ->action(function (MaintenanceWindow $record): void {
                app(MaintenanceWindowService::class)->endNow($record, PanelUser::find());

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
                app(MaintenanceWindowService::class)->cancel($record, PanelUser::find());

                Notification::make()->success()->title(__('monitoring_panel.notifications.window_cancelled'))->send();
            });
    }

    /** Pencerenin kopyasını yeni bir kayıt olarak oluşturur (iş mantığı serviste); tarih sonradan düzenlenir. */
    private static function duplicate(): Action
    {
        return Action::make('duplicateWindow')
            ->label(__('monitoring_panel.actions.duplicate'))
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->authorize('create')
            ->action(function (MaintenanceWindow $record) {
                $copy = app(MaintenanceWindowService::class)->duplicate(
                    $record,
                    __('monitoring_panel.maintenance.copy_title', ['title' => $record->title]),
                    PanelUser::find(),
                );

                Notification::make()->success()->title(__('monitoring_panel.notifications.window_duplicated'))->send();

                return redirect(MaintenanceWindowResource::getUrl('edit', ['record' => $copy]));
            });
    }
}
