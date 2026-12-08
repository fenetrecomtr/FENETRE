<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Billing\Subscriptions\SubscriptionResource;
use App\Filament\Resources\Billing\Subscriptions\Tables\SubscriptionsTable;
use App\Filament\Resources\Billing\Support\BillingCustomerTab;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Models\Billing\Subscription;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Müşteri / Faturalama: abonelikler. */
class BillingSubscriptionsRelationManager extends BillingCustomerTab
{
    protected static string $relationship = 'subscriptions';

    protected static function tabKey(): string
    {
        return 'subscriptions';
    }

    protected static function recordUrl(Model $record): string
    {
        return SubscriptionResource::getUrl('view', ['record' => $record]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('public_id')
            ->modifyQueryUsing(fn ($query) => $query->with('items'))
            ->columns([
                TextColumn::make('status')->label(__('billing_panel.fields.status'))->badge(),
                TextColumn::make('billing_period')->label(__('billing_panel.fields.period'))->badge(),
                TextColumn::make('mrr')->label(__('billing_panel.fields.mrr'))->alignEnd()
                    ->state(fn (Subscription $record): string => MoneyDisplay::format(SubscriptionsTable::monthlyRecurring($record), $record->currency)),
                TextColumn::make('current_period_end')->label(__('billing_panel.fields.period_end'))->date()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([$this->openAction()])
            ->recordUrl(fn (Model $record): string => static::recordUrl($record));
    }
}
