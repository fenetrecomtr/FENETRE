<?php

namespace App\Policies;

use App\Enums\Billing\EDocumentStatus;
use App\Enums\Billing\InvoiceSeries;
use App\Enums\Billing\InvoiceStatus;
use App\Models\Billing\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Faturalar ve kredi notları. Kesilmiş belge değiştirilemez: düzenleme yalnız taslakta; hata düzeltme `void`
 * (ödemesiz) veya kredi notudur. Resmî e-belge bağlantısı ayrı izne bağlıdır.
 */
class BillingInvoicePolicy extends PermissionPolicy implements GuardsRecordState
{
    use ImmutableRecordRules;

    protected function group(): string
    {
        return 'invoices';
    }

    public function update(User $user, Model $record): bool
    {
        return $record instanceof Invoice && $record->status === InvoiceStatus::Draft && parent::update($user, $record);
    }

    public function void(User $user, Model $record): bool
    {
        return $record instanceof Invoice
            && $record->series === InvoiceSeries::Invoice
            && $record->status === InvoiceStatus::Issued
            && $this->can($user, 'void');
    }

    public function issueCreditNote(User $user, Model $record): bool
    {
        return $record instanceof Invoice
            && $record->series === InvoiceSeries::Invoice
            && in_array($record->status, [InvoiceStatus::Issued, InvoiceStatus::Paid], true)
            && $this->can($user, 'credit_note');
    }

    public function linkLegalDocument(User $user, Model $record): bool
    {
        // Yalnız kesilmiş satış faturası ve resmî belgesi beklenen (ya da reddedilmiş) kayıt: geçersiz kılınmış ya da zaten bağlı belge ezilmez.
        return $record instanceof Invoice
            && $record->series === InvoiceSeries::Invoice
            && in_array($record->status, [InvoiceStatus::Issued, InvoiceStatus::Paid], true)
            && in_array($record->e_document_status, [EDocumentStatus::Pending, EDocumentStatus::Rejected], true)
            && $this->can($user, 'link_legal_document');
    }
}
