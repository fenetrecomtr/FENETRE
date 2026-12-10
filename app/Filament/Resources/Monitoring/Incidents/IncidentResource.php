<?php

namespace App\Filament\Resources\Monitoring\Incidents;

use App\Enums\Monitoring\IncidentStatus;
use App\Enums\Monitoring\StateReason;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Monitoring\Incidents\Pages\EditIncident;
use App\Filament\Resources\Monitoring\Incidents\Pages\ListIncidents;
use App\Filament\Resources\Monitoring\Incidents\Pages\ViewIncident;
use App\Filament\Resources\Monitoring\Incidents\Schemas\IncidentInfolist;
use App\Filament\Resources\Monitoring\Incidents\Tables\IncidentsTable;
use App\Models\Monitoring\MonitoringIncident;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Olaylar: izleyicilerdeki sağlıksız dönemler ve durum sayfası bileşenleri için elle açılan olaylar. Olay yalnızca sistem (ya da "Olay Aç" eylemi) tarafından açılır;
 * düzenlemede yalnız kök neden ve postmortem değişir. Olay silinmez.
 */
class IncidentResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = MonitoringIncident::class;

    protected static ?string $slug = 'incidents';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.monitoring');
    }

    public static function getModelLabel(): string
    {
        return __('monitoring_panel.incidents.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('monitoring_panel.incidents.plural');
    }

    /** Menü rozeti: açık ve kabul edilmiş (çözülmemiş) olay sayısı; yoksa rozet görünmez. */
    public static function getNavigationBadge(): ?string
    {
        $count = MonitoringIncident::query()->where('status', '<>', IncidentStatus::Resolved)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('root_cause')
                ->label(__('monitoring_panel.fields.root_cause'))
                ->options(StateReason::class)
                ->native(false),
            Textarea::make('postmortem')
                ->label(__('monitoring_panel.fields.postmortem'))
                ->rows(8)
                ->maxLength(20000)
                ->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return IncidentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return IncidentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIncidents::route('/'),
            'view' => ViewIncident::route('/{record}'),
            'edit' => EditIncident::route('/{record}/edit'),
        ];
    }
}
