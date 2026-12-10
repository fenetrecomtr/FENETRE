<?php

namespace App\Http\Controllers\Billing;

use App\Models\Billing\Invoice;
use App\Services\Billing\Portal\InvoiceDocument;
use App\Services\Billing\Portal\PortalOverview;
use Symfony\Component\HttpFoundation\Response;

/**
 * Oturumsuz tek fatura indirme: yalnız ödemeyi başlatan tarayıcının dönüş sayfasına basılan kısa ömürlü imzalı adres.
 * Başka hiçbir müşteri sayfasına erişim vermez; taslak ve numarasız belge 404 verir.
 */
final class InvoiceDownloadController extends BillingController
{
    /** İmzalı indirme adresinin ömrü (dakika). */
    public const MINUTES = 60;

    public function __construct(private readonly PortalOverview $overview, private readonly InvoiceDocument $documents) {}

    /** Kayıt imza doğrulandıktan sonra aranır: imzasız istek, belge olsun olmasın aynı 403'ü alır. */
    public function __invoke(string $invoice): Response
    {
        $invoice = Invoice::query()->where('public_id', $invoice)->firstOrFail();
        // Müşterisi silinmiş (soft delete) faturanın belgesi sunulmaz: 500 değil 404.
        $customer = $invoice->customer ?? abort(404);
        $this->useLocale($customer->locale);

        $document = $this->overview->invoice($customer, $invoice->public_id);
        abort_if($document === null, 404);

        return $this->documents->response($document);
    }
}
