<?php

namespace App\Filament\Resources\Licensing\LicenseActivations\Tables;

use App\Enums\Licensing\ActivationStatus;
use App\Filament\Actions\Licensing\ActivationActions;
use App\Filament\Actions\Licensing\DateRangeFilter;
use App\Models\LicenseActivation;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Aktivasyon listesi: son görülme bayatladıkça renk değişir (izleme için ön sinyal). */
class LicenseActivationsTable
{
    private const STALE_DAYS = 3;

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('domain')->label(__('license_panel.fields.domain'))->fontFamily(FontFamily::Mono)->searchable()->copyable(),
                TextColumn::make('license.customer.name')->label(__('license_panel.fields.customer'))->searchable(),
                TextColumn::make('license.key_hint')->label(__('license_panel.fields.key_hint'))->fontFamily(FontFamily::Mono)->searchable(),
                TextColumn::make('status')->label(__('license_panel.fields.status'))->badge()->sortable(),
                TextColumn::make('last_seen_at')
                    ->label(__('license_panel.fields.last_seen_at'))
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable()
                    ->color(fn (LicenseActivation $record): ?string => match (true) {
                        $record->last_seen_at->lte(now()->subDays(self::STALE_DAYS * 2 + 2)) => 'danger',
                        $record->last_seen_at->lte(now()->subDays(self::STALE_DAYS)) => 'warning',
                        default => null,
                    }),
                TextColumn::make('reported_version')->label(__('license_panel.fields.reported_version'))->fontFamily(FontFamily::Mono)->sortable(),
                TextColumn::make('last_ip')->label(__('license_panel.fields.last_ip'))->fontFamily(FontFamily::Mono)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('activation_count')->label(__('license_panel.fields.activation_count'))->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('installation.label')->label(__('license_panel.fields.installation'))->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('last_seen_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('license_panel.fields.status'))->options(ActivationStatus::class)->multiple(),
                SelectFilter::make('license_id')->label(__('license_panel.fields.license'))->relationship('license', 'key_hint')->searchable()->preload(),
                Filter::make('stale')
                    ->label(__('license_panel.filters.stale', ['days' => self::STALE_DAYS]))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('status', ActivationStatus::Active)->where('last_seen_at', '<', now()->subDays(self::STALE_DAYS))),
                SelectFilter::make('reported_version')
                    ->label(__('license_panel.fields.reported_version'))
                    ->options(fn (): array => LicenseActivation::query()->whereNotNull('reported_version')->distinct()->orderBy('reported_version')->pluck('reported_version', 'reported_version')->all())
                    ->multiple(),
                DateRangeFilter::make('last_seen_at', __('license_panel.fields.last_seen_at')),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['default' => 1, 'md' => 2, 'xl' => 4])
            ->persistFiltersInSession()
            ->recordActions([
                ViewAction::make()->iconButton(),
                ActivationActions::release()->iconButton(),
            ])
            ->recordAction(ViewAction::class)
            ->toolbarActions([]);
    }
}
