<?php

namespace App\Filament\Resources\Billing\Ledger;

use App\Enums\Billing\LedgerAccount;
use App\Enums\Billing\LedgerDirection;
use App\Enums\Billing\LedgerEntryType;
use App\Enums\Currency;
use App\Filament\Resources\Billing\Concerns\InBillingNavigationGroup;
use App\Filament\Resources\Billing\Concerns\IsReadOnlyResource;
use App\Filament\Resources\Billing\Ledger\Pages\ListLedgerEntries;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Billing\LedgerEntry;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Faturalama: Cari Defter. Salt ekleme (append-only) kayıtlardır; panelde yalnız listelenir. Bakiye kolon değildir,
 * kayıtların toplamından hesaplanır. Elle düzeltme yeni bir satır olarak yazılır (yalnız Sahip, parola doğrulamalı).
 */
class LedgerEntryResource extends Resource
{
    use InBillingNavigationGroup, IsReadOnlyResource, UsesReadableRouteKey;

    protected static ?string $model = LedgerEntry::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?int $navigationSort = 80;

    public static function getModelLabel(): string
    {
        return __('billing_panel.ledger.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('billing_panel.ledger.plural');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('customer');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('occurred_at')->label(__('billing_panel.fields.occurred_at'))->dateTime()->sortable(),
                TextColumn::make('customer.name')->label(__('billing_panel.fields.customer'))->searchable(),
                TextColumn::make('entry_type')->label(__('billing_panel.fields.type'))->badge()->sortable(),
                TextColumn::make('account')->label(__('billing_panel.fields.account'))->badge()->color('gray'),
                TextColumn::make('direction')->label(__('billing_panel.fields.direction'))->badge()
                    ->color(fn (LedgerDirection $state): string => $state === LedgerDirection::Debit ? 'warning' : 'success'),
                MoneyDisplay::column('amount', __('billing_panel.fields.amount')),
                TextColumn::make('source')->label(__('billing_panel.ledger.source'))->fontFamily(FontFamily::Mono)->toggleable(isToggledHiddenByDefault: true)
                    ->state(fn (LedgerEntry $record): string => $record->source_type.'#'.$record->source_id),
                TextColumn::make('memo')->label(__('billing_panel.fields.memo'))->limit(50)->placeholder('—')->toggleable(),
            ])
            ->defaultSort('occurred_at', 'desc')
            ->filters([
                SelectFilter::make('customer_id')->label(__('billing_panel.fields.customer'))->searchable()
                    ->relationship('customer', 'name'),
                SelectFilter::make('entry_type')->label(__('billing_panel.fields.type'))->options(LedgerEntryType::class)->multiple(),
                SelectFilter::make('account')->label(__('billing_panel.fields.account'))->options(LedgerAccount::class),
                SelectFilter::make('currency')->label(__('billing_panel.fields.currency'))->options(Currency::class),
                Filter::make('occurred_between')
                    ->label(__('billing_panel.filters.occurred_between'))
                    ->schema([
                        DatePicker::make('from')->label(__('billing_panel.filters.from')),
                        DatePicker::make('until')->label(__('billing_panel.filters.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, string $from): Builder => $q->whereDate('occurred_at', '>=', $from))
                        ->when($data['until'] ?? null, fn (Builder $q, string $until): Builder => $q->whereDate('occurred_at', '<=', $until))),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['default' => 1, 'md' => 2, 'xl' => 4])
            ->persistFiltersInSession();
    }

    public static function getPages(): array
    {
        return ['index' => ListLedgerEntries::route('/')];
    }
}
