<?php

namespace App\Filament\Resources\Billing\Subscriptions\Schemas;

use App\Filament\Resources\Billing\Subscriptions\Tables\SubscriptionsTable;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Billing\Subscription;
use App\Models\Billing\SubscriptionItem;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;

/** Abonelik ayrıntısı: özet, dönem, kalemler (dondurulmuş fiyatlarla) ve kayıtlı ödeme yöntemi (yalnız marka + son 4 hane). */
class SubscriptionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('billing_panel.subscriptions.sections.summary'))->icon(Heroicon::OutlinedArrowPath)->columns(3)->schema([
                TextEntry::make('customer.name')->label(__('billing_panel.fields.customer'))
                    ->url(fn (Subscription $record): ?string => $record->customer !== null ? CustomerResource::getUrl('view', ['record' => $record->customer]) : null),
                TextEntry::make('status')->label(__('billing_panel.fields.status'))->badge(),
                TextEntry::make('billing_period')->label(__('billing_panel.fields.period'))->badge(),
                TextEntry::make('collection_method')->label(__('billing_panel.fields.collection'))->badge()->color('gray'),
                TextEntry::make('gateway')->label(__('billing_panel.fields.gateway'))->badge()->color('gray'),
                TextEntry::make('mrr')->label(__('billing_panel.fields.mrr'))
                    ->state(fn (Subscription $record): string => MoneyDisplay::format(SubscriptionsTable::monthlyRecurring($record), $record->currency)),
                TextEntry::make('defaultPaymentMethod.last4')->label(__('billing_panel.fields.card'))->fontFamily(FontFamily::Mono)->placeholder('—')
                    ->state(fn (Subscription $record): ?string => $record->defaultPaymentMethod?->last4 === null ? null : trim(($record->defaultPaymentMethod->brand ?? '').' •••• '.$record->defaultPaymentMethod->last4)),
                TextEntry::make('coupon.code')->label(__('billing_panel.fields.coupon_code'))->fontFamily(FontFamily::Mono)->placeholder('—'),
            ]),
            Section::make(__('billing_panel.subscriptions.sections.period'))->icon(Heroicon::OutlinedCalendarDays)->columns(3)->schema([
                TextEntry::make('started_at')->label(__('billing_panel.fields.started_at'))->dateTime(),
                TextEntry::make('current_period_start')->label(__('billing_panel.fields.period_start'))->dateTime(),
                TextEntry::make('current_period_end')->label(__('billing_panel.fields.period_end'))->dateTime(),
                TextEntry::make('trial_ends_at')->label(__('billing_panel.fields.trial_ends_at'))->dateTime()->placeholder('—'),
                TextEntry::make('next_invoice_at')->label(__('billing_panel.fields.next_invoice_at'))->dateTime()->placeholder('—'),
                IconEntry::make('cancel_at_period_end')->label(__('billing_panel.fields.cancel_at_period_end'))->boolean()->trueColor('warning')->falseColor('gray'),
                TextEntry::make('cancel_reason')->label(__('billing_panel.fields.cancel_reason'))->badge()->placeholder('—'),
                TextEntry::make('past_due_since')->label(__('billing_panel.fields.past_due_since'))->dateTime()->placeholder('—'),
                TextEntry::make('renewal_attempts')->label(__('billing_panel.fields.renewal_attempts')),
            ]),
            Section::make(__('billing_panel.subscriptions.sections.items'))->icon(Heroicon::OutlinedListBullet)->schema([
                RepeatableEntry::make('items')->hiddenLabel()->contained(false)->columns(5)->schema([
                    TextEntry::make('kind')->label(__('billing_panel.fields.type'))->badge()->color('gray'),
                    TextEntry::make('name')->label(__('billing_panel.fields.name'))
                        ->state(fn (SubscriptionItem $record): ?string => $record->plan_id !== null ? $record->plan?->name : $record->module?->name),
                    TextEntry::make('status')->label(__('billing_panel.fields.status'))->badge(),
                    TextEntry::make('unit_amount')->label(__('billing_panel.fields.unit_amount'))
                        ->state(fn (SubscriptionItem $record): string => MoneyDisplay::format($record->unit_amount, $record->subscription->currency)),
                    TextEntry::make('removal_at')->label(__('billing_panel.fields.removal_at'))->date()->placeholder('—'),
                ]),
            ]),
        ]);
    }
}
