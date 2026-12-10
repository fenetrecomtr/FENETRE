<?php

namespace App\Filament\Resources\Billing\ExchangeRates;

use App\Auth\Permission;
use App\Enums\Billing\ExchangeRateSource;
use App\Enums\Currency;
use App\Filament\Resources\Billing\Concerns\InSystemNavigationGroup;
use App\Filament\Resources\Billing\Concerns\IsReadOnlyResource;
use App\Filament\Resources\Billing\ExchangeRates\Pages\ListExchangeRates;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Billing\ExchangeRate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

/**
 * Sistem: Kurlar. Kurlar yalnız raporlama içindir (fiyat çevirisinde kullanılmaz); TCMB'den saatlik gelir, eksik gün
 * için elle kur girilebilir. Kayıtlar düzenlenmez/silinmez. Erişim `BillingExchangeRatePolicy` ile
 * (faturalama ayar izinleri) denetlenir.
 */
class ExchangeRateResource extends Resource
{
    use InSystemNavigationGroup, IsReadOnlyResource, UsesReadableRouteKey;

    protected static ?string $model = ExchangeRate::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?int $navigationSort = 72;

    public static function getModelLabel(): string
    {
        return __('billing_panel.rates.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('billing_panel.rates.plural');
    }

    public static function canViewAny(): bool
    {
        return Gate::allows(Permission::SettingsBillingView->value);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('rate_date')->label(__('billing_panel.rates.date'))->date()->sortable(),
                TextColumn::make('pair')->label(__('billing_panel.rates.pair'))->fontFamily(FontFamily::Mono)
                    ->state(fn (ExchangeRate $record): string => $record->base_currency.' / '.$record->quote_currency),
                TextColumn::make('rate')->label(__('billing_panel.rates.rate'))->fontFamily(FontFamily::Mono)->alignEnd()->sortable(),
                TextColumn::make('source')->label(__('billing_panel.fields.source'))->badge(),
            ])
            ->defaultSort('rate_date', 'desc')
            ->filters([
                SelectFilter::make('base_currency')->label(__('billing_panel.rates.base'))->options(Currency::class),
                SelectFilter::make('quote_currency')->label(__('billing_panel.rates.quote'))->options(Currency::class),
                SelectFilter::make('source')->label(__('billing_panel.fields.source'))->options(ExchangeRateSource::class),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListExchangeRates::route('/')];
    }
}
