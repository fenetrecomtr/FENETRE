<?php

namespace App\Services\Billing\Portal;

use App\Enums\Billing\InvoiceSeries;
use App\Models\Billing\Invoice;
use App\Models\Customer;
use App\Services\Accounts\CustomerAreaUrls;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Faturalar sekmesinin satırları: numara, tarih, tutar, durum ve PDF adresi. Yalnız oturumdaki müşterinin numaralı
 * (kesilmiş) belgeleri listelenir; kredi notları da burada, kendi serisiyle görünür.
 */
final class PortalInvoiceRows
{
    public function __construct(private readonly PortalOverview $overview, private readonly CustomerAreaUrls $area) {}

    /**
     * Faturalar sekmesinin bir sayfası.
     *
     * @return LengthAwarePaginator<int, array{id: string, number: string, creditNote: bool, issued: string|null, issuedIso: string|null, total: string, status: array{label: string, variant: string}, href: string}>
     */
    public function page(Customer $customer, mixed $requested): LengthAwarePaginator
    {
        $total = $this->overview->invoiceCount($customer);
        $page = PortalPages::clamp($requested, $total);
        $rows = $this->for($customer, PortalPages::PER_PAGE, PortalPages::offset($page));

        return PortalPages::paginate($rows, $total, $page, $this->area->url('invoices'));
    }

    /**
     * @param  int|null  $limit  Verilirse `$offset`ten itibaren en yeni N belge (ana sayfa özeti, sayfalar).
     * @return list<array{id: string, number: string, creditNote: bool, issued: string|null, issuedIso: string|null, total: string, status: array{label: string, variant: string}, href: string}>
     */
    public function for(Customer $customer, ?int $limit = null, int $offset = 0): array
    {
        return $this->overview->invoices($customer, $limit, $offset)
            ->map(fn (Invoice $invoice): array => [
                'id' => $invoice->public_id,
                'number' => (string) $invoice->number,
                'creditNote' => $invoice->series === InvoiceSeries::CreditNote,
                'issued' => PortalFormat::date($invoice->issued_at),
                'issuedIso' => PortalFormat::iso($invoice->issued_at),
                'total' => PortalFormat::money($invoice->total, $invoice->currency->value),
                'status' => ['label' => $invoice->status->getLabel(), 'variant' => PortalFormat::badge($invoice->status->getColor())],
                'href' => $this->area->url('invoice', params: ['invoice' => $invoice->public_id]),
            ])
            ->values()
            ->all();
    }
}
