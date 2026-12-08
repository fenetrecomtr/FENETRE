<?php

namespace App\Filament\Resources\Billing\Orders\Schemas;

use App\Filament\Resources\Billing\Invoices\InvoiceResource;
use App\Filament\Resources\Billing\Payments\PaymentResource;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Billing\Invoice;
use App\Models\Billing\Order;
use App\Models\Billing\OrderItem;
use App\Models\Billing\Payment;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;

/** Sipariş ayrıntısı: özet, tutarlar, fatura bilgisi anlık görüntüsü, kalemler, ödemeler, faturalar. */
class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('billing_panel.orders.sections.summary'))->icon(Heroicon::OutlinedShoppingCart)->columns(3)->schema([
                TextEntry::make('number')->label(__('billing_panel.fields.number'))->fontFamily(FontFamily::Mono)->copyable()->placeholder('—'),
                TextEntry::make('status')->label(__('billing_panel.fields.status'))->badge(),
                TextEntry::make('type')->label(__('billing_panel.fields.type'))->badge(),
                TextEntry::make('customer.name')->label(__('billing_panel.fields.customer'))
                    ->url(fn (Order $record): ?string => $record->customer !== null ? CustomerResource::getUrl('view', ['record' => $record->customer]) : null),
                TextEntry::make('source')->label(__('billing_panel.fields.source'))->badge()->color('gray'),
                TextEntry::make('placed_at')->label(__('billing_panel.fields.placed_at'))->dateTime()->placeholder('—'),
                TextEntry::make('expires_at')->label(__('billing_panel.fields.expires_at'))->dateTime()->placeholder('—'),
                TextEntry::make('paid_at')->label(__('billing_panel.fields.paid_at'))->dateTime()->placeholder('—'),
                TextEntry::make('fulfilled_at')->label(__('billing_panel.fields.fulfilled_at'))->dateTime()->placeholder('—'),
                TextEntry::make('cancel_reason')->label(__('billing_panel.fields.cancel_reason'))->placeholder('—')->columnSpanFull()->visible(fn (Order $record): bool => $record->cancel_reason !== null),
            ]),
            Section::make(__('billing_panel.orders.sections.amounts'))->icon(Heroicon::OutlinedCalculator)->columns(3)->schema([
                MoneyDisplay::entry('subtotal', __('billing_panel.fields.subtotal')),
                MoneyDisplay::entry('discount_total', __('billing_panel.fields.discount_total')),
                MoneyDisplay::entry('tax_total', __('billing_panel.fields.tax_total')),
                MoneyDisplay::entry('total', __('billing_panel.fields.total'))->weight('bold'),
                TextEntry::make('tax_treatment')->label(__('billing_panel.fields.tax_treatment'))->badge()->color('gray')->placeholder('—'),
                TextEntry::make('tax_rate')->label(__('billing_panel.fields.tax_rate'))->suffix(' %')->placeholder('—'),
            ]),
            Section::make(__('billing_panel.orders.sections.items'))->icon(Heroicon::OutlinedListBullet)->schema([
                RepeatableEntry::make('items')->hiddenLabel()->contained(false)->columns(5)->schema([
                    TextEntry::make('description')->label(__('billing_panel.fields.description'))->columnSpan(2),
                    TextEntry::make('billing_period')->label(__('billing_panel.fields.period'))->badge(),
                    MoneyDisplay::entry('net_amount', __('billing_panel.fields.net_amount'), 'currency')
                        ->state(fn (OrderItem $record): string => MoneyDisplay::format($record->net_amount, $record->order->currency)),
                    MoneyDisplay::entry('total', __('billing_panel.fields.total'), 'currency')
                        ->state(fn (OrderItem $record): string => MoneyDisplay::format($record->total, $record->order->currency)),
                ]),
            ]),
            Section::make(__('billing_panel.orders.sections.payments'))->icon(Heroicon::OutlinedCreditCard)->collapsible()->schema([
                RepeatableEntry::make('payments')->hiddenLabel()->contained(false)->columns(4)->placeholder(__('billing_panel.common.none'))->schema([
                    TextEntry::make('public_id')->label(__('billing_panel.fields.reference'))->fontFamily(FontFamily::Mono)->limit(10)
                        ->url(fn (Payment $record): string => PaymentResource::getUrl('view', ['record' => $record])),
                    TextEntry::make('kind')->label(__('billing_panel.fields.type'))->badge(),
                    TextEntry::make('status')->label(__('billing_panel.fields.status'))->badge(),
                    MoneyDisplay::entry('amount', __('billing_panel.fields.amount')),
                ]),
            ]),
            Section::make(__('billing_panel.orders.sections.invoices'))->icon(Heroicon::OutlinedDocumentText)->collapsible()->schema([
                RepeatableEntry::make('invoices')->hiddenLabel()->contained(false)->columns(4)->placeholder(__('billing_panel.common.none'))->schema([
                    TextEntry::make('number')->label(__('billing_panel.fields.number'))->fontFamily(FontFamily::Mono)->placeholder('—')
                        ->url(fn (Invoice $record): string => InvoiceResource::getUrl('view', ['record' => $record])),
                    TextEntry::make('series')->label(__('billing_panel.fields.series'))->badge()->color('gray'),
                    TextEntry::make('status')->label(__('billing_panel.fields.status'))->badge(),
                    MoneyDisplay::entry('total', __('billing_panel.fields.total')),
                ]),
            ]),
            Section::make(__('billing_panel.orders.sections.billing_party'))->icon(Heroicon::OutlinedBuildingOffice)->collapsed()->columns(3)->schema([
                TextEntry::make('bill_name')->label(__('billing_panel.fields.bill_name'))->placeholder('—'),
                TextEntry::make('bill_tax_id')->label(__('billing_panel.fields.tax_id'))->placeholder('—'),
                TextEntry::make('bill_tax_office')->label(__('billing_panel.fields.tax_office'))->placeholder('—'),
                TextEntry::make('bill_email')->label(__('billing_panel.fields.email'))->placeholder('—'),
                TextEntry::make('bill_country')->label(__('billing_panel.fields.country'))->placeholder('—'),
                TextEntry::make('bill_city')->label(__('billing_panel.fields.city'))->placeholder('—'),
                TextEntry::make('bill_address')->label(__('billing_panel.fields.address'))->placeholder('—')->columnSpanFull(),
                TextEntry::make('notes')->label(__('billing_panel.fields.notes'))->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }
}
