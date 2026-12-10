<?php

namespace App\Filament\Resources\Monitoring\Monitors\RelationManagers;

use App\Enums\Monitoring\ProbeOutcome;
use App\Support\Lang\Locales;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Ham denetim sonuçları (en yeni üstte, sayfalı). Salt okunur. */
class ProbeResultsRelationManager extends RelationManager
{
    protected static string $relationship = 'probeResults';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedSignal;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('monitoring_panel.tabs.probe_results');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('checked_at')
            ->columns([
                TextColumn::make('checked_at')->label(__('monitoring_panel.fields.checked_at'))->dateTime(Locales::dateTimeFormat(withSeconds: true))->sortable(),
                TextColumn::make('outcome')->label(__('monitoring_panel.fields.outcome'))->badge(),
                TextColumn::make('http_status')->label(__('monitoring_panel.fields.http_status'))->placeholder('—'),
                TextColumn::make('latency_ms')->label(__('monitoring_panel.fields.latency'))->suffix(' ms')->placeholder('—'),
                TextColumn::make('failure_code')
                    ->label(__('monitoring_panel.fields.failure_code'))
                    ->formatStateUsing(fn ($state): string => __('monitoring.failure_codes.'.$state->value))
                    ->placeholder('—'),
                TextColumn::make('resolved_ip')->label(__('monitoring_panel.fields.resolved_ip'))->fontFamily(FontFamily::Mono)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('in_maintenance')->label(__('monitoring_panel.fields.in_maintenance'))->boolean()->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_retry')->label(__('monitoring_panel.fields.is_retry'))->boolean()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('checked_at', 'desc')
            ->filters([
                SelectFilter::make('outcome')->label(__('monitoring_panel.fields.outcome'))->options(ProbeOutcome::class),
            ])
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyStateHeading(__('monitoring_panel.empty.probe_results'));
    }
}
