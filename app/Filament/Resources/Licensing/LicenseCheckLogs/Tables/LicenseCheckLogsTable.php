<?php

namespace App\Filament\Resources\Licensing\LicenseCheckLogs\Tables;

use App\Enums\Licensing\CheckOutcome;
use App\Enums\Licensing\LicenseEndpoint;
use App\Filament\Actions\Licensing\DateRangeFilter;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Kontrol günlüğü listesi: otomatik yenilenir, sorunlu çağrılar tek filtreyle ayrılır. */
class LicenseCheckLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label(__('license_panel.fields.time'))->dateTime()->sortable(),
                TextColumn::make('endpoint')->label(__('license_panel.fields.endpoint'))->badge()->sortable(),
                TextColumn::make('outcome')->label(__('license_panel.fields.outcome'))->badge()->sortable(),
                TextColumn::make('license.key_hint')->label(__('license_panel.fields.key_hint'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextColumn::make('domain')->label(__('license_panel.fields.domain'))->fontFamily(FontFamily::Mono)->searchable()->placeholder('—'),
                TextColumn::make('ip')->label(__('license_panel.fields.ip'))->fontFamily(FontFamily::Mono)->searchable(),
                TextColumn::make('client_version')->label(__('license_panel.fields.client_version'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextColumn::make('http_status')->label(__('license_panel.fields.http_status'))->sortable(),
                TextColumn::make('duration_ms')->label(__('license_panel.fields.duration_ms'))->suffix(' ms')->sortable(),
                TextColumn::make('request_id')->label(__('license_panel.fields.request_id'))->fontFamily(FontFamily::Mono)->searchable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('30s')
            ->filters([
                SelectFilter::make('endpoint')->label(__('license_panel.fields.endpoint'))->options(LicenseEndpoint::class)->multiple(),
                SelectFilter::make('outcome')->label(__('license_panel.fields.outcome'))->options(CheckOutcome::class)->multiple(),
                SelectFilter::make('license_id')->label(__('license_panel.fields.license'))->relationship('license', 'key_hint')->searchable(),
                Filter::make('problems_only')
                    ->label(__('license_panel.filters.problems_only'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('outcome', '!=', CheckOutcome::Active)),
                DateRangeFilter::make('created_at', __('license_panel.fields.time')),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['default' => 1, 'md' => 3, 'xl' => 5])
            ->persistFiltersInSession()
            ->recordActions([ViewAction::make()->iconButton()])
            ->recordAction(ViewAction::class)
            ->toolbarActions([]);
    }
}
