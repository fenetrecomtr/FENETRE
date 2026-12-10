<?php

namespace App\Filament\Resources\Monitoring\Components\Tables;

use App\Auth\Permission;
use App\Enums\Monitoring\HealthState;
use App\Models\Monitoring\Component;
use App\Models\User;
use App\Services\Monitoring\Incidents\IncidentManager;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Bileşen listesi: ad, grup, denetim sonucu, elle durum ve halka açıklık. */
class ComponentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('monitoring_status.panel.components.fields.name'))
                    ->state(fn (Component $record): string => $record->getTranslation('name', app()->getLocale(), true))
                    ->weight('medium'),
                TextColumn::make('key')->label(__('monitoring_status.panel.components.fields.key'))->fontFamily('mono')->searchable(),
                TextColumn::make('group_key')->label(__('monitoring_status.panel.components.fields.group_key'))->badge()->color('gray'),
                TextColumn::make('state')->label(__('monitoring_status.panel.components.fields.state'))->badge(),
                TextColumn::make('status_override')->label(__('monitoring_status.panel.components.fields.status_override'))->badge()->placeholder('—'),
                IconColumn::make('is_public')->label(__('monitoring_status.panel.components.fields.is_public'))->boolean(),
                TextColumn::make('sort')->label(__('monitoring_status.panel.components.fields.sort'))->sortable(),
            ])
            ->defaultSort('sort')
            ->recordActions([
                Action::make('openIncident')
                    ->label(__('monitoring_panel.actions.open_incident'))
                    ->icon(Heroicon::OutlinedBellAlert)
                    ->color('danger')
                    ->authorize(fn (): bool => (bool) auth()->user()?->can(Permission::IncidentsManage->value))
                    ->modalHeading(__('monitoring_panel.actions.open_component_incident'))
                    ->schema([
                        Select::make('peak')
                            ->label(__('monitoring_panel.fields.peak_state'))
                            ->options([HealthState::Degraded->value => HealthState::Degraded->getLabel(), HealthState::Down->value => HealthState::Down->getLabel()])
                            ->default(HealthState::Degraded->value)
                            ->required()
                            ->native(false),
                        Toggle::make('public')->label(__('monitoring_panel.fields.publish_now'))->default(false),
                    ])
                    ->action(function (Component $record, array $data): void {
                        $user = auth()->user();
                        $incident = app(IncidentManager::class)->openForComponent(
                            $record,
                            $user instanceof User ? $user : null,
                            HealthState::from($data['peak']),
                            [],
                            (bool) ($data['public'] ?? false) && (bool) $user?->can(Permission::IncidentsPublish->value),
                        );

                        // Açık olay varsa yenisi açılmaz; seçilen tepe durumu ve yayın tercihi uygulanmadığı için kullanıcı uyarılır.
                        $incident->wasRecentlyCreated
                            ? Notification::make()->success()->title(__('monitoring_panel.notifications.incident_opened'))->body($incident->public_id)->send()
                            : Notification::make()->warning()->title(__('monitoring_panel.notifications.incident_already_open'))->body($incident->public_id)->send();
                    }),
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ]);
    }
}
