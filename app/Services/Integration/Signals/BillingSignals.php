<?php

namespace App\Services\Integration\Signals;

use App\Enums\Comms\NotificationEvent;
use App\Models\Billing\Invoice;
use App\Services\Integration\SignalSender;

/**
 * Faturalama bildirimlerinden ödeme, abonelik ve iade olayları `BillingNotifier` üzerinden zaten bağlıdır;
 * burada yalnız fatura kesildi ve fatura vadesi geçti olayları yer alır.
 */
final class BillingSignals
{
    public function __construct(private readonly SignalSender $sender) {}

    /** Fatura kesildi (müşteriye). */
    public function invoiceIssued(Invoice $invoice): void
    {
        $this->sender->send(NotificationEvent::BillingInvoiceIssued, $this->context($invoice, 'invoice-issued-'.$invoice->public_id));
    }

    /** Vadesi geçmiş fatura; `$stage` her hafta için bir artar ve tekrar hatırlatmayı tekilleştirir. */
    public function invoiceOverdue(Invoice $invoice, int $stage): void
    {
        $this->sender->send(NotificationEvent::BillingInvoiceOverdue, $this->context($invoice, 'invoice-overdue-'.$invoice->public_id.'-'.$stage));
    }

    /** @return array<string, mixed> */
    private function context(Invoice $invoice, string $dedupe): array
    {
        $customer = $invoice->customer;

        return [
            'customer' => $customer,
            'subject' => $invoice,
            'dedupe' => $dedupe,
            'data' => [
                'customer.name' => (string) $customer?->name,
                'invoice.number' => (string) $invoice->number,
                'invoice.total' => $invoice->total.' '.$invoice->currency->value,
                'invoice.due_at' => $invoice->due_at?->toDateString() ?? '',
            ],
        ];
    }
}
