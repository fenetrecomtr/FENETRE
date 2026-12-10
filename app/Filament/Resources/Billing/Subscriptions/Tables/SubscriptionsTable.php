<?php

namespace App\Filament\Resources\Billing\Subscriptions\Tables;

use App\Contracts\Billing\MoneyCalculator;
use App\Enums\Billing\CollectionMethod;
use App\Enums\Billing\ItemStatus;
use App\Enums\Billing\SubscriptionStatus;
use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Models\Billing\Subscription;
use App\Services\Billing\Subscriptions\PlanItems;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SubscriptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('customer.name')->label(__('billing_panel.fields.customer'))->searchable(),
                TextColumn::make('status')->label(__('billing_panel.fields.status'))->badge()->sortable(),
                TextColumn::make('billing_period')->label(__('billing_panel.fields.period'))->badge()->sortable(),
                TextColumn::make('items_summary')->label(__('billing_panel.fields.items'))->wrap()
                    ->state(fn (Subscription $record): string => $record->items
                        ->where('status', '!=', ItemStatus::Removed)
                        ->map(fn ($item): string => (string) ($item->plan_id !== null ? $item->plan->name : $item->module?->name))
                        ->filter()->implode(', ')),
                TextColumn::make('mrr')->label(__('billing_panel.fields.mrr'))->alignEnd()
                    ->state(fn (Subscription $record): string => MoneyDisplay::format(self::monthlyRecurring($record), $record->currency)),
                TextColumn::make('current_period_end')->label(__('billing_panel.fields.period_end'))->date()->sortable(),
                TextColumn::make('collection_method')->label(__('billing_panel.fields.collection'))->badge()->color('gray')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('currency')->label(__('billing_panel.fields.currency'))->badge()->color('gray')->formatStateUsing(fn (Currency $state): string => $state->value)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('billing_panel.fields.status'))->options(SubscriptionStatus::class)->multiple(),
                SelectFilter::make('billing_period')->label(__('billing_panel.fields.period'))->options(BillingPeriod::class),
                SelectFilter::make('currency')->label(__('billing_panel.fields.currency'))->options(Currency::class),
                SelectFilter::make('collection_method')->label(__('billing_panel.fields.collection'))->options(CollectionMethod::class),
                Filter::make('renewing_soon')
                    ->label(__('billing_panel.filters.renewing_soon'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereBetween('current_period_end', [now(), now()->addDays(30)])),
                Filter::make('cancel_at_period_end')
                    ->label(__('billing_panel.filters.cancel_at_period_end'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('cancel_at_period_end', true)),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['default' => 1, 'md' => 2, 'xl' => 3])
            ->persistFiltersInSession()
            ->recordActions([ViewAction::make()->iconButton()]);
    }

    /** Aylık yinelenen gelir: bugün yürürlükte olan kalemlerin (planlı düşürmede yalnız mevcut plan) dondurulmuş birim fiyat toplamı (yıllık abonelikte 12'ye bölünür). */
    public static function monthlyRecurring(Subscription $subscription): string
    {
        $money = app(MoneyCalculator::class);
        $currency = $subscription->currency->value;

        $total = $money->sum(array_values($subscription->items
            ->filter(fn ($item): bool => PlanItems::inEffect($item, now()))
            ->map(fn ($item): string => $money->multiply($item->unit_amount, (string) $item->quantity, $currency))
            ->all()));

        return match ($subscription->billing_period) {
            BillingPeriod::Yearly => $money->ratio($total, 1, 12, $currency),
            BillingPeriod::Monthly => $total,
            BillingPeriod::OneTime => $money->round('0', $currency),
        };
    }
}
