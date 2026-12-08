<?php

namespace App\Filament\Resources\Billing\Payments\Schemas;

use App\Filament\Resources\Billing\Orders\OrderResource;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Billing\Payment;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;

/** Ödeme ayrıntısı. Kart bilgisi yalnız marka + son 4 hane; sağlayıcı referansları salt okunur ve kopyalanabilir. */
class PaymentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('billing_panel.payments.sections.summary'))->icon(Heroicon::OutlinedCreditCard)->columns(3)->schema([
                TextEntry::make('public_id')->label(__('billing_panel.fields.reference'))->fontFamily(FontFamily::Mono)->copyable(),
                TextEntry::make('status')->label(__('billing_panel.fields.status'))->badge(),
                TextEntry::make('kind')->label(__('billing_panel.fields.type'))->badge(),
                TextEntry::make('customer.name')->label(__('billing_panel.fields.customer'))
                    ->url(fn (Payment $record): ?string => $record->customer !== null ? CustomerResource::getUrl('view', ['record' => $record->customer]) : null),
                TextEntry::make('order.number')->label(__('billing_panel.fields.order'))->fontFamily(FontFamily::Mono)->placeholder('—')
                    ->url(fn (Payment $record): ?string => $record->order !== null ? OrderResource::getUrl('view', ['record' => $record->order]) : null),
                TextEntry::make('gateway')->label(__('billing_panel.fields.gateway'))->badge()->color('gray'),
                MoneyDisplay::entry('amount', __('billing_panel.fields.amount'))->weight('bold'),
                MoneyDisplay::entry('fee_amount', __('billing_panel.fields.fee_amount'))->placeholder('—'),
                TextEntry::make('paid_at')->label(__('billing_panel.fields.paid_at'))->dateTime()->placeholder('—'),
            ]),
            Section::make(__('billing_panel.payments.sections.card'))->icon(Heroicon::OutlinedLockClosed)->columns(3)->schema([
                TextEntry::make('card_brand')->label(__('billing_panel.fields.card_brand'))->placeholder('—'),
                TextEntry::make('card_last4')->label(__('billing_panel.fields.card_last4'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                IconEntry::make('three_ds')->label(__('billing_panel.fields.three_ds'))->boolean(),
            ]),
            Section::make(__('billing_panel.payments.sections.review'))->icon(Heroicon::OutlinedExclamationTriangle)->columns(2)->visible(fn (Payment $record): bool => $record->needs_review || $record->failure_code !== null)->schema([
                IconEntry::make('needs_review')->label(__('billing_panel.fields.needs_review'))->boolean()->trueColor('danger'),
                TextEntry::make('review_reason')->label(__('billing_panel.fields.review_reason'))->placeholder('—'),
                TextEntry::make('failure_code')->label(__('billing_panel.fields.failure_code'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('failure_message')->label(__('billing_panel.fields.failure_message'))->placeholder('—'),
            ]),
            Section::make(__('billing_panel.payments.sections.references'))->icon(Heroicon::OutlinedHashtag)->collapsed()->columns(2)->schema([
                TextEntry::make('provider_session_ref')->label(__('billing_panel.fields.provider_session'))->fontFamily(FontFamily::Mono)->copyable()->placeholder('—'),
                TextEntry::make('provider_payment_ref')->label(__('billing_panel.fields.provider_payment'))->fontFamily(FontFamily::Mono)->copyable()->placeholder('—'),
                TextEntry::make('manual_reference')->label(__('billing_panel.fields.bank_reference'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('last_synced_at')->label(__('billing_panel.fields.last_synced_at'))->dateTime()->placeholder('—'),
            ]),
            Section::make(__('billing_panel.payments.sections.refunds'))->icon(Heroicon::OutlinedArrowUturnLeft)->collapsible()->schema([
                RepeatableEntry::make('refunds')->hiddenLabel()->contained(false)->columns(4)->placeholder(__('billing_panel.common.none'))->schema([
                    TextEntry::make('reason')->label(__('billing_panel.fields.reason'))->badge(),
                    TextEntry::make('status')->label(__('billing_panel.fields.status'))->badge(),
                    MoneyDisplay::entry('amount', __('billing_panel.fields.amount')),
                    TextEntry::make('processed_at')->label(__('billing_panel.fields.processed_at'))->dateTime()->placeholder('—'),
                ]),
            ]),
        ]);
    }
}
