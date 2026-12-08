<?php

namespace App\Http\Controllers\Billing;

use App\Http\Responses\PortalPageRenderer;
use App\Services\Billing\Portal\InvoiceDocument;
use App\Services\Billing\Portal\PortalInvoiceRows;
use App\Services\Billing\Portal\PortalLicenseCards;
use App\Services\Billing\Portal\PortalOverview;
use App\Services\Billing\Portal\PortalSubscriptionCards;
use App\Services\Billing\Portal\PortalTimeline;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Müşteri alanının okuma sayfaları (genel bakış, lisanslar, faturalar, geçmiş) ve fatura belgesi (PDF) ucu. Yalnız
 * oturumdaki müşterinin kayıtları okunur; başka müşterinin faturası 404 verir. Abonelik ve profil sayfaları kendi
 * denetleyicilerindedir.
 */
final class PortalController extends BillingController
{
    /** Genel bakışta gösterilen son fatura sayısı. */
    private const RECENT_INVOICES = 5;

    public function __construct(
        private readonly PortalPageRenderer $pages,
        private readonly PortalOverview $overview,
        private readonly PortalLicenseCards $licenses,
        private readonly PortalSubscriptionCards $subscriptions,
        private readonly PortalInvoiceRows $invoices,
        private readonly PortalTimeline $timeline,
        private readonly InvoiceDocument $documents,
    ) {}

    public function home(Request $request): Response
    {
        $customer = CurrentCustomer::of($request);
        $licenses = $this->licenses->for($customer);

        return $this->pages->account($request, 'overview', 'billing.portal.home', __('site_customer_area.home.title'), [
            'licenseCount' => count($licenses),
            'activeLicenseCount' => count(array_filter($licenses, fn (array $license): bool => $license['status']['variant'] === 'success')),
            'subscription' => $this->subscriptions->primary($customer),
            'invoices' => $this->invoices->for($customer, self::RECENT_INVOICES),
        ]);
    }

    public function licenses(Request $request): Response
    {
        return $this->pages->account($request, 'licenses', 'billing.portal.licenses', __('site_customer_area.licenses.title'), [
            'licenses' => $this->licenses->for(CurrentCustomer::of($request)),
        ]);
    }

    public function invoices(Request $request): Response
    {
        return $this->pages->account($request, 'invoices', 'billing.portal.invoices', __('site_customer_area.invoices.title'), [
            'pages' => $this->invoices->page(CurrentCustomer::of($request), $request->query('page')),
        ]);
    }

    public function history(Request $request): Response
    {
        return $this->pages->account($request, 'history', 'billing.portal.history', __('site_customer_area.history.title'), [
            'pages' => $this->timeline->page(CurrentCustomer::of($request), $request->query('page')),
        ]);
    }

    public function invoice(Request $request, string $invoice): Response
    {
        $document = $this->overview->invoice(CurrentCustomer::of($request), $invoice);
        abort_if($document === null, 404);

        return $this->documents->response($document);
    }
}
