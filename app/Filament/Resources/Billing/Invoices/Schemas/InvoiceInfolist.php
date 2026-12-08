<?php

namespace App\Filament\Resources\Billing\Invoices\Schemas;

use App\Filament\Resources\Billing\Invoices\InvoiceResource;
use App\Filament\Resources\Billing\Orders\OrderResource;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Billing\Invoice;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;

/** Fatura ayrıntısı: özet, resmî belge durumu, kredi notları ve yazdırılabilir belge önizlemesi. */
class InvoiceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('billing_panel.invoices.sections.summary'))->icon(Heroicon::OutlinedDocumentText)->columns(3)->schema([
                TextEntry::make('number')->label(__('billing_panel.fields.number'))->fontFamily(FontFamily::Mono)->copyable()->placeholder('—'),
                TextEntry::make('series')->label(__('billing_panel.fields.series'))->badge()->color('gray'),
                TextEntry::make('status')->label(__('billing_panel.fields.status'))->badge(),
                TextEntry::make('customer.name')->label(__('billing_panel.fields.customer'))
                    ->url(fn (Invoice $record): ?string => $record->customer !== null ? CustomerResource::getUrl('view', ['record' => $record->customer]) : null),
                TextEntry::make('order.number')->label(__('billing_panel.fields.order'))->fontFamily(FontFamily::Mono)->placeholder('—')
                    ->url(fn (Invoice $record): ?string => $record->order !== null ? OrderResource::getUrl('view', ['record' => $record->order]) : null),
                TextEntry::make('originalInvoice.number')->label(__('billing_panel.fields.original_invoice'))->fontFamily(FontFamily::Mono)->placeholder('—')
                    ->url(fn (Invoice $record): ?string => $record->originalInvoice !== null ? InvoiceResource::getUrl('view', ['record' => $record->originalInvoice]) : null),
                MoneyDisplay::entry('total', __('billing_panel.fields.total'))->weight('bold'),
                TextEntry::make('issued_at')->label(__('billing_panel.fields.issued_at'))->dateTime()->placeholder('—'),
                TextEntry::make('due_at')->label(__('billing_panel.fields.due_at'))->date()->placeholder('—'),
                TextEntry::make('paid_at')->label(__('billing_panel.fields.paid_at'))->dateTime()->placeholder('—'),
                TextEntry::make('voided_at')->label(__('billing_panel.fields.voided_at'))->dateTime()->placeholder('—')->visible(fn (Invoice $record): bool => $record->voided_at !== null),
                TextEntry::make('void_reason')->label(__('billing_panel.fields.void_reason'))->placeholder('—')->visible(fn (Invoice $record): bool => $record->voided_at !== null),
            ]),
            Section::make(__('billing_panel.invoices.sections.legal'))->icon(Heroicon::OutlinedScale)->columns(3)->collapsible()->schema([
                TextEntry::make('legal_kind')->label(__('billing_panel.fields.legal_kind'))->badge()->color('gray'),
                TextEntry::make('e_document_status')->label(__('billing_panel.fields.e_document_status'))->badge(),
                TextEntry::make('e_document_no')->label(__('billing_panel.fields.e_document_no'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('e_document_uuid')->label(__('billing_panel.fields.e_document_uuid'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('e_document_linked_at')->label(__('billing_panel.fields.linked_at'))->dateTime()->placeholder('—'),
            ]),
            Section::make(__('billing_panel.invoices.sections.credit_notes'))->icon(Heroicon::OutlinedReceiptRefund)->collapsible()->visible(fn (Invoice $record): bool => $record->creditNotes()->exists())->schema([
                RepeatableEntry::make('creditNotes')->hiddenLabel()->contained(false)->columns(3)->schema([
                    TextEntry::make('number')->label(__('billing_panel.fields.number'))->fontFamily(FontFamily::Mono)->placeholder('—')
                        ->url(fn (Invoice $record): string => InvoiceResource::getUrl('view', ['record' => $record])),
                    TextEntry::make('status')->label(__('billing_panel.fields.status'))->badge(),
                    MoneyDisplay::entry('total', __('billing_panel.fields.total')),
                ]),
            ]),
            Section::make(__('billing_panel.invoices.sections.document'))->icon(Heroicon::OutlinedPrinter)->schema([
                ViewEntry::make('document')->hiddenLabel()->view('filament.billing.invoice-document')->columnSpanFull(),
            ]),
        ]);
    }
}
