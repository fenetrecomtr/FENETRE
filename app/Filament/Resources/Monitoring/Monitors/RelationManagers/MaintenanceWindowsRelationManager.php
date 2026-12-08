<?php

namespace App\Filament\Resources\Monitoring\Monitors\RelationManagers;

use App\Filament\Resources\Monitoring\MaintenanceWindows\Tables\MaintenanceWindowsTable;
use App\Models\Monitoring\MaintenanceWindow;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Bu izleyiciyi kapsayan bakım pencereleri (tüm kurulumları kapsayanlar listede yer almaz). Salt okunur. */
class MaintenanceWindowsRelationManager extends RelationManager
{
    protected static string $relationship = 'maintenanceWindows';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedWrenchScrewdriver;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('monitoring_panel.tabs.maintenance');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')->label(__('monitoring_panel.fields.title'))->searchable(),
                TextColumn::make('next')
                    ->label(__('monitoring_panel.fields.next_occurrence'))
                    ->state(fn (MaintenanceWindow $record): ?string => MaintenanceWindowsTable::nextOccurrence($record)?->start->isoFormat('LLL')),
                TextColumn::make('duration_minutes')->label(__('monitoring_panel.fields.duration'))->suffix(' '.__('monitoring_panel.units.minutes')),
                TextColumn::make('recurrence')->label(__('monitoring_panel.fields.recurrence'))->badge()->color('gray'),
                TextColumn::make('status')
                    ->label(__('monitoring_panel.fields.status'))
                    ->badge()
                    ->state(fn (MaintenanceWindow $record): string => MaintenanceWindowsTable::statusOf($record)['label'])
                    ->color(fn (MaintenanceWindow $record): string => MaintenanceWindowsTable::statusOf($record)['color']),
            ])
            ->defaultSort('starts_at', 'desc')
            ->emptyStateHeading(__('monitoring_panel.empty.maintenance'));
    }
}
