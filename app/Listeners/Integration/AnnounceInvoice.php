<?php

namespace App\Listeners\Integration;

use App\Enums\Billing\InvoiceStatus;
use App\Models\Billing\Invoice;
use App\Services\Integration\Signals\BillingSignals;

/** Fatura "kesildi" durumuna geçtiğinde (doğrudan kesilerek ya da taslaktan) müşteriye bildirim gönderir. */
final class AnnounceInvoice
{
    public function __construct(private readonly BillingSignals $signals) {}

    /** Fatura doğrudan "kesildi" durumunda oluşturuldu. */
    public function whenCreated(Invoice $invoice): void
    {
        if ($invoice->status === InvoiceStatus::Issued) {
            $this->signals->invoiceIssued($invoice);
        }
    }

    /** Fatura durumu bu kayıtla "kesildi"ye döndü (başka alan güncellemeleri bildirim üretmez). */
    public function whenUpdated(Invoice $invoice): void
    {
        if ($invoice->status === InvoiceStatus::Issued && $invoice->wasChanged('status')) {
            $this->signals->invoiceIssued($invoice);
        }
    }
}
