<?php

namespace App\Filament\Resources\Monitoring\MaintenanceWindows\Schemas;

use App\Auth\Permission;
use App\Enums\Monitoring\MaintenanceRecurrence;
use App\Filament\Support\TranslatableForm;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MaintenanceWindow;
use Carbon\CarbonImmutable;
use Closure;
use DateTimeZone;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/** Bakım penceresi formu: kapsam, zaman (pencerenin kendi saat diliminde), tekrar ve halka açık mesaj. */
class MaintenanceWindowForm
{
    /** En uzun pencere süresi (dakika): 7 gün. */
    private const MAX_DURATION_MINUTES = 10080;

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('monitoring_panel.sections.window'))->icon(Heroicon::OutlinedWrenchScrewdriver)->columns(2)->schema([
                TextInput::make('title')->label(__('monitoring_panel.fields.title'))->required()->maxLength(150)->columnSpanFull(),
                Textarea::make('description')->label(__('monitoring_panel.fields.description'))->rows(2)->maxLength(2000)->columnSpanFull(),
            ]),
            Section::make(__('monitoring_panel.sections.scope'))->icon(Heroicon::OutlinedServerStack)->schema([
                ToggleButtons::make('applies_to_all')
                    ->label(__('monitoring_panel.fields.scope'))
                    ->boolean(__('monitoring_panel.scope.all'), __('monitoring_panel.scope.selected_label'))
                    ->default(false)
                    ->inline()
                    ->live(),
                Select::make('monitors')
                    ->label(__('monitoring_panel.fields.monitors'))
                    ->relationship('monitors', 'public_id', fn (Builder $query): Builder => $query->with('installation'))
                    ->multiple()
                    ->searchable()
                    ->getOptionLabelFromRecordUsing(fn (InstallationMonitor $record): string => self::monitorLabel($record))
                    ->getSearchResultsUsing(fn (string $search): array => InstallationMonitor::query()
                        ->whereHas('installation', fn (Builder $installations) => $installations
                            ->where('label', 'like', '%'.$search.'%')
                            ->orWhere('domain', 'like', '%'.$search.'%'))
                        ->with('installation')
                        ->limit(50)
                        ->get()
                        ->mapWithKeys(fn (InstallationMonitor $monitor): array => [$monitor->getKey() => self::monitorLabel($monitor)])
                        ->all())
                    ->visible(fn (Get $get): bool => ! $get('applies_to_all'))
                    ->required(fn (Get $get): bool => ! $get('applies_to_all')),
            ]),
            Section::make(__('monitoring_panel.sections.schedule'))->icon(Heroicon::OutlinedCalendarDays)->columns(2)->schema([
                Select::make('timezone')
                    ->label(__('monitoring_panel.fields.timezone'))
                    ->options(fn (): array => array_combine(DateTimeZone::listIdentifiers(), DateTimeZone::listIdentifiers()))
                    ->default(fn (): string => config('app.timezone'))
                    ->searchable()
                    ->required()
                    ->live(),
                TextInput::make('duration_minutes')
                    ->label(__('monitoring_panel.fields.duration'))
                    ->helperText(__('monitoring_panel.help.duration'))
                    ->numeric()->integer()->minValue(1)->maxValue(self::MAX_DURATION_MINUTES)
                    ->suffix(__('monitoring_panel.units.minutes'))
                    ->default(60)
                    ->required()
                    ->live(onBlur: true),
                DateTimePicker::make('starts_at')
                    ->label(__('monitoring_panel.fields.starts_at'))
                    ->seconds(false)
                    ->timezone(fn (Get $get): string => $get('timezone') ?: config('app.timezone'))
                    ->required()
                    ->live(onBlur: true)
                    ->rule(fn (Get $get, string $operation): Closure => self::notAlreadyOver($get, $operation)),
                Select::make('recurrence')
                    ->label(__('monitoring_panel.fields.recurrence'))
                    ->options(MaintenanceRecurrence::class)
                    ->default(MaintenanceRecurrence::None->value)
                    ->required()
                    ->native(false)
                    ->live(),
                DateTimePicker::make('recurrence_ends_at')
                    ->label(__('monitoring_panel.fields.recurrence_ends_at'))
                    ->seconds(false)
                    ->timezone(fn (Get $get): string => $get('timezone') ?: config('app.timezone'))
                    ->after('starts_at')
                    ->visible(fn (Get $get): bool => ! self::isOneTime($get)),
                TextEntry::make('overlap_notice')
                    ->hiddenLabel()
                    ->state(fn (Get $get, ?MaintenanceWindow $record): ?string => self::overlapNotice($get, $record))
                    ->visible(fn (Get $get, ?MaintenanceWindow $record): bool => self::overlapNotice($get, $record) !== null)
                    ->icon(Heroicon::OutlinedInformationCircle)
                    ->color('warning')
                    ->columnSpanFull(),
            ]),
            Section::make(__('monitoring_panel.sections.visibility'))->icon(Heroicon::OutlinedBellSlash)->schema([
                Toggle::make('suppress_notifications')
                    ->label(__('monitoring_panel.fields.suppress_notifications'))
                    ->helperText(__('monitoring_panel.help.suppress_notifications'))
                    ->default(true),
                Toggle::make('is_public')
                    ->label(__('monitoring_panel.fields.is_public'))
                    ->helperText(__('monitoring_panel.help.window_public'))
                    ->visible(fn (): bool => Gate::allows(Permission::IncidentsPublish->value))
                    ->live(),
                TranslatableForm::tabs(['public_message' => 'textarea'], ['public_message' => __('monitoring_panel.fields.public_message')])
                    ->visible(fn (Get $get): bool => Gate::allows(Permission::IncidentsPublish->value) && (bool) $get('is_public')),
            ]),
        ]);
    }

    /** Seçili tekrar "tekrarsız" mı? Select durumu enum veya ham değer olarak gelebilir. */
    private static function isOneTime(Get $get): bool
    {
        $recurrence = $get('recurrence');

        return ($recurrence instanceof MaintenanceRecurrence ? $recurrence : MaintenanceRecurrence::tryFrom((string) $recurrence)) === MaintenanceRecurrence::None;
    }

    /** Tek seferlik pencere, başlangıcı geçmişte VE süresi de dolmuşsa kabul edilmez (devam edenler serbest). */
    private static function notAlreadyOver(Get $get, string $operation): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($get, $operation): void {
            if ($operation !== 'create' || blank($value) || ! self::isOneTime($get)) {
                return;
            }

            $end = CarbonImmutable::parse($value, $get('timezone') ?: config('app.timezone'))->addMinutes((int) $get('duration_minutes'));

            if ($end->isPast()) {
                $fail(__('monitoring_panel.validation.window_in_past'));
            }
        };
    }

    /** Aynı zamanda sürecek, kapsamı kesişen başka pencere varsa bilgi notu (engellemez). */
    private static function overlapNotice(Get $get, ?MaintenanceWindow $record): ?string
    {
        $start = $get('starts_at');
        $minutes = (int) $get('duration_minutes');

        if (blank($start) || $minutes < 1) {
            return null;
        }

        $from = CarbonImmutable::parse($start, $get('timezone') ?: config('app.timezone'))->utc();
        $to = $from->addMinutes($minutes);
        $monitorIds = array_map('intval', (array) $get('monitors'));
        $appliesToAll = (bool) $get('applies_to_all');

        $count = MaintenanceWindow::query()
            ->when($record !== null, fn (Builder $query) => $query->whereKeyNot($record->getKey()))
            ->where('is_active', true)
            ->whereNull('cancelled_at')
            ->where('starts_at', '<', $to)
            ->whereRaw('DATE_ADD(starts_at, INTERVAL duration_minutes MINUTE) > ?', [$from])
            ->where(fn (Builder $query) => $query
                ->where('applies_to_all', true)
                ->when($appliesToAll, fn (Builder $inner) => $inner->orWhere('applies_to_all', false))
                ->when(! $appliesToAll && $monitorIds !== [], fn (Builder $inner) => $inner->orWhereHas('monitors', fn (Builder $monitors) => $monitors->whereKey($monitorIds))))
            ->count();

        return $count > 0 ? __('monitoring_panel.help.window_overlap', ['count' => $count]) : null;
    }

    private static function monitorLabel(InstallationMonitor $monitor): string
    {
        $installation = $monitor->installation;

        return $installation === null ? $monitor->public_id : trim($installation->label.' '.($installation->domain ? '('.$installation->domain.')' : ''));
    }
}
