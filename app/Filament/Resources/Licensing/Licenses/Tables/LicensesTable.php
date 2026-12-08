<?php

namespace App\Filament\Resources\Licensing\Licenses\Tables;

use App\Enums\Licensing\LicenseStatus;
use App\Filament\Actions\Licensing\DateRangeFilter;
use App\Filament\Actions\Licensing\LicenseActions;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Licensing\Licenses\Schemas\LicenseInfolist;
use App\Models\License;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Lisans listesi: sağlık sinyalleri (süre, son denetim) renkle öne çıkar; kritik işlemler satır menüsündedir. */
class LicensesTable
{
    /** Bu kadar gün denetim yapmayan lisans "bayat" sayılır; iki katında kritik renk alır. */
    private const STALE_DAYS = 3;

    private const EXPIRING_DAYS = 30;

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key_hint')
                    ->label(__('license_panel.fields.key_hint'))
                    ->formatStateUsing(fn (string $state): string => LicenseInfolist::maskedHint($state))
                    ->fontFamily(FontFamily::Mono)
                    ->searchable(),
                TextColumn::make('customer.name')
                    ->label(__('license_panel.fields.customer'))
                    ->searchable()
                    ->sortable()
                    ->url(fn (License $record): ?string => $record->customer !== null ? CustomerResource::getUrl('view', ['record' => $record->customer]) : null),
                TextColumn::make('plan.name')->label(__('license_panel.fields.plan')),
                TextColumn::make('status')->label(__('license_panel.fields.status'))->badge()->sortable(),
                TextColumn::make('expires_at')
                    ->label(__('license_panel.fields.expires_at'))
                    ->dateTime()
                    ->sortable()
                    ->placeholder(__('license_panel.never_expires'))
                    ->color(fn (License $record): ?string => self::expiryColor($record)),
                TextColumn::make('active_activations_count')
                    ->label(__('license_panel.fields.active_bindings'))
                    ->formatStateUsing(fn (int $state, License $record): string => $state.' / '.$record->max_activations)
                    ->sortable(),
                TextColumn::make('last_check_at')
                    ->label(__('license_panel.fields.last_check_at'))
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable()
                    ->placeholder(__('license_panel.never_checked'))
                    ->color(fn (License $record): ?string => self::checkColor($record)),
                TextColumn::make('last_check_verdict')->label(__('license_panel.fields.last_check_verdict'))->badge()->toggleable(),
                TextColumn::make('reported_version')->label(__('license_panel.fields.reported_version'))->fontFamily(FontFamily::Mono)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label(__('license_panel.fields.issued_at'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters(self::filters(), layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['default' => 1, 'md' => 2, 'xl' => 4])
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->recordActions([
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
                ActionGroup::make(LicenseActions::all()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    LicenseActions::bulkSuspend(),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    /** @return list<BaseFilter> */
    private static function filters(): array
    {
        return [
            SelectFilter::make('status')->label(__('license_panel.fields.status'))->options(LicenseStatus::class)->multiple(),
            SelectFilter::make('customer_id')->label(__('license_panel.fields.customer'))->relationship('customer', 'name')->searchable()->preload()->multiple(),
            SelectFilter::make('plan_id')->label(__('license_panel.fields.plan'))->relationship('plan', 'code')->searchable()->preload()->multiple(),
            Filter::make('expiring')
                ->label(__('license_panel.filters.expiring', ['days' => self::EXPIRING_DAYS]))
                ->toggle()
                ->query(fn (Builder $query): Builder => $query->where('status', LicenseStatus::Active)->whereBetween('expires_at', [now(), now()->addDays(self::EXPIRING_DAYS)])),
            Filter::make('expired')
                ->label(__('license_panel.filters.expired'))
                ->toggle()
                ->query(fn (Builder $query): Builder => $query->where('expires_at', '<=', now())),
            Filter::make('never_checked')
                ->label(__('license_panel.filters.never_checked'))
                ->toggle()
                ->query(fn (Builder $query): Builder => $query->whereNull('last_check_at')),
            Filter::make('stale')
                ->label(__('license_panel.filters.stale', ['days' => self::STALE_DAYS]))
                ->toggle()
                ->query(fn (Builder $query): Builder => $query->where('last_check_at', '<', now()->subDays(self::STALE_DAYS))),
            DateRangeFilter::make('created_at', __('license_panel.fields.issued_at')),
            TrashedFilter::make(),
        ];
    }

    /** Süresi geçmiş: tehlike; 30 gün içinde dolacak: uyarı. */
    private static function expiryColor(License $record): ?string
    {
        if ($record->expires_at === null) {
            return null;
        }

        return match (true) {
            $record->expires_at->isPast() => 'danger',
            $record->expires_at->lte(now()->addDays(self::EXPIRING_DAYS)) => 'warning',
            default => null,
        };
    }

    /** Denetim sinyali bayatladıkça: uyarı, ardından tehlike (izleme için ön sinyal). */
    private static function checkColor(License $record): ?string
    {
        if ($record->last_check_at === null) {
            return null;
        }

        return match (true) {
            $record->last_check_at->lte(now()->subDays(self::STALE_DAYS * 2 + 2)) => 'danger',
            $record->last_check_at->lte(now()->subDays(self::STALE_DAYS)) => 'warning',
            default => null,
        };
    }
}
