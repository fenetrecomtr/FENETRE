<?php

namespace App\Filament\Resources\Billing\Invoices\Actions;

use App\Enums\Billing\InvoiceLegalKind;
use App\Filament\Resources\Billing\Support\BillingAudit;
use App\Filament\Resources\Billing\Support\CriticalAction;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Filament\Support\PanelUser;
use App\Models\Billing\Invoice;
use App\Services\Billing\Invoicing\InvoiceException;
use App\Services\Billing\Invoicing\InvoiceService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/** Fatura eylemleri: yazdır, resmî belge bağla, kredi notu kes, geçersiz kıl. */
final class InvoiceActions
{
    /** Tarayıcının yazdırma penceresini açar (PDF olarak kaydetme dahil); yalnız belge alanı basılır. */
    public static function print(): Action
    {
        return Action::make('printInvoice')
            ->label(__('billing_panel.invoices.actions.print'))
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->visible(fn (Invoice $record): bool => $record->number !== null)
            ->alpineClickHandler('window.print()');
    }

    /** Yöneticinin kendi sisteminde kestiği resmî e-arşiv/e-fatura numarasını bağlar. */
    public static function linkLegalDocument(): Action
    {
        $action = Action::make('linkLegalDocument')
            ->label(__('billing_panel.invoices.actions.link_legal'))
            ->icon(Heroicon::OutlinedLink)
            ->authorize(fn (Invoice $record): bool => Gate::allows('linkLegalDocument', $record))
            ->modalHeading(__('billing_panel.invoices.actions.link_legal'))
            ->schema([
                Select::make('kind')->label(__('billing_panel.fields.legal_kind'))->required()
                    ->options([InvoiceLegalKind::EArchive->value => InvoiceLegalKind::EArchive->getLabel(), InvoiceLegalKind::EInvoice->value => InvoiceLegalKind::EInvoice->getLabel()]),
                TextInput::make('document_no')->label(__('billing_panel.fields.e_document_no'))->required()->maxLength(40)
                    ->unique(table: Invoice::class, column: 'e_document_no', ignorable: fn (Invoice $record): Invoice => $record)
                    ->extraInputAttributes(['class' => 'font-mono']),
                TextInput::make('uuid')->label(__('billing_panel.fields.e_document_uuid'))->uuid()->maxLength(64)->extraInputAttributes(['class' => 'font-mono']),
            ]);

        return CriticalAction::wrap($action, function (array $data, Invoice $invoice): void {
            abort_unless(Gate::allows('linkLegalDocument', $invoice), 403);

            app(InvoiceService::class)->linkLegalDocument($invoice, InvoiceLegalKind::from($data['kind']), $data['document_no'], $data['uuid'] ?? null, PanelUser::id());

            BillingAudit::record($invoice, 'invoice_legal_document_linked', ['kind' => $data['kind'], 'document_no' => $data['document_no']]);
            Notification::make()->success()->title(__('billing_panel.invoices.notifications.linked'))->send();
        }, sudo: false, expected: [InvoiceException::class]);
    }

    /** Kredi notu keser (kritik, parola doğrulamalı). Tutar boş bırakılırsa kalan tutarın tamamı kredilenir. */
    public static function creditNote(): Action
    {
        $action = Action::make('issueCreditNote')
            ->label(__('billing_panel.invoices.actions.credit_note'))
            ->icon(Heroicon::OutlinedReceiptRefund)
            ->color('warning')
            ->authorize(fn (Invoice $record): bool => Gate::allows('issueCreditNote', $record))
            ->modalHeading(__('billing_panel.invoices.actions.credit_note'))
            ->modalDescription(fn (Invoice $record): string => __('billing_panel.invoices.actions.credit_note_hint', [
                'remaining' => MoneyDisplay::format(app(InvoiceService::class)->creditableAmount($record), $record->currency),
            ]))
            ->schema(fn (): array => [
                TextInput::make('amount')->label(__('billing_panel.invoices.actions.credit_amount'))->numeric()->minValue(0.0001)->maxValue(999999999999999)->rule('decimal:0,4')->helperText(__('billing_panel.invoices.actions.credit_amount_hint')),
                Textarea::make('reason')->label(__('billing_panel.fields.reason'))->required()->rows(2)->maxLength(250),
                ...CriticalAction::sudoFields(),
            ]);

        return CriticalAction::wrap($action, function (array $data, Invoice $invoice): void {
            abort_unless(Gate::allows('issueCreditNote', $invoice), 403);

            $note = app(InvoiceService::class)->issueCreditNote($invoice, filled($data['amount'] ?? null) ? (string) $data['amount'] : null, null, $data['reason']);

            BillingAudit::record($invoice, 'credit_note_issued', ['credit_note' => $note->number, 'amount' => $note->total, 'reason' => $data['reason']]);
            Notification::make()->success()->title(__('billing_panel.invoices.notifications.credit_note', ['number' => $note->number]))->send();
        }, expected: [InvoiceException::class]);
    }

    /** Faturayı geçersiz kılar: yalnız ödemesiz, kredi notsuz ve resmî belgesiz fatura (kuralı servis denetler). */
    public static function void(): Action
    {
        $action = Action::make('voidInvoice')
            ->label(__('billing_panel.invoices.actions.void'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->authorize(fn (Invoice $record): bool => Gate::allows('void', $record))
            ->modalHeading(__('billing_panel.invoices.actions.void'))
            ->modalDescription(__('billing_panel.invoices.actions.void_hint'))
            ->schema(fn (): array => [
                Textarea::make('reason')->label(__('billing_panel.fields.reason'))->required()->rows(2)->maxLength(250),
                ...CriticalAction::sudoFields(),
            ]);

        return CriticalAction::wrap($action, function (array $data, Invoice $invoice): void {
            abort_unless(Gate::allows('void', $invoice), 403);

            app(InvoiceService::class)->void($invoice, $data['reason']);

            BillingAudit::record($invoice, 'invoice_voided', ['reason' => $data['reason']]);
            Notification::make()->success()->title(__('billing_panel.invoices.notifications.voided'))->send();
        }, expected: [InvoiceException::class]);
    }
}
