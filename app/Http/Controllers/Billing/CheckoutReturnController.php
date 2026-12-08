<?php

namespace App\Http\Controllers\Billing;

use App\Http\Responses\CheckoutPageRenderer;
use App\Models\Billing\Order;
use App\Services\Accounts\AccountUrls;
use App\Services\Accounts\CustomerAreaUrls;
use App\Services\Accounts\CustomerSession;
use App\Services\Billing\Checkout\CheckoutLinks;
use App\Services\Billing\Checkout\CheckoutOutcome;
use App\Services\Billing\Checkout\CheckoutOutcomeResolver;
use App\Services\Billing\Checkout\CheckoutState;
use App\Services\Billing\Checkout\CheckoutSummaryPresenter;
use App\Services\Billing\Checkout\PayerBrowser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sağlayıcıdan dönüş ve vazgeçme sayfaları (başarılı / etkinleştiriliyor / beklemede / başarısız / vazgeçildi tek şablonda,
 * durum sorgulamalı). Erişim: imzalı adres + siparişe özel belirteç. Sayfalar yalnız okur; sonuç sağlayıcıdan okunan kayda göre
 * çözülür (`CheckoutOutcomeResolver`), bu yüzden çift dönüş/yenileme ikinci sipariş, fatura veya anahtar üretmez. Müşteri alanı
 * bağlantısı o müşterinin açık oturumuna doğrudan, diğerlerine girişe gider; oturumsuz fatura indirme yalnız ödemeyi
 * başlatan tarayıcıya kısa ömürlü imzalı adresle verilir (`PayerBrowser`).
 */
final class CheckoutReturnController extends BillingController
{
    /** Sonuç beklenirken sayfanın kendini yenileme aralığı (saniye); betiksiz çalışır (`<meta http-equiv="refresh">`). */
    private const REFRESH_SECONDS = 5;

    public function __construct(
        private readonly CheckoutOutcomeResolver $outcomes,
        private readonly CheckoutLinks $links,
        private readonly CheckoutSummaryPresenter $summaries,
        private readonly CheckoutPageRenderer $pages,
        private readonly PayerBrowser $payers,
        private readonly CustomerSession $customers,
        private readonly AccountUrls $accounts,
        private readonly CustomerAreaUrls $area,
    ) {}

    public function show(Request $request, Order $order): Response
    {
        $this->authorizeOrder($request, $order);

        return $this->render($request, $order, $this->outcomes->resolve($order));
    }

    /** Müşteri sağlayıcı sayfasından vazgeçip döndü: sipariş açık kalır, yeniden denenebilir. */
    public function cancelled(Request $request, Order $order): Response
    {
        $this->authorizeOrder($request, $order);

        return $this->render($request, $order, $this->outcomes->resolve($order), true);
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless($this->links->accepts($order, $request->query('token')), 403);

        $this->useLocale($order->locale);
    }

    private function render(Request $request, Order $order, CheckoutOutcome $outcome, bool $cancelled = false): Response
    {
        $locale = app()->getLocale();
        $state = $outcome->state;
        // Sağlayıcı sayfasından vazgeçilip dönüldüğünde ödeme hiç başlamamış görünür: "tamamlanmadı" yerine "vazgeçildi" denir.
        $result = $cancelled && $state === CheckoutState::Incomplete ? 'abandoned' : $state->value;
        $customer = $state === CheckoutState::Success ? $order->customer : null;
        $signedIn = $customer !== null && $this->customers->current($request)?->customer_id === $customer->id;
        $invoice = $outcome->invoice;
        $invoiceUrl = match (true) {
            $customer === null || $invoice === null => null,
            $signedIn => $this->area->url('invoice', $locale, ['invoice' => $invoice->public_id]),
            $this->payers->mayDownloadInvoice($request->session(), $order->refresh()) => URL::temporarySignedRoute($this->area->routeName('download', $locale), now()->addMinutes(InvoiceDownloadController::MINUTES), ['invoice' => $invoice->public_id]),
            default => null,
        };

        return $this->pages->render(
            $request,
            'billing.checkout.return',
            __("site_checkout.result.{$result}.title"),
            __("site_checkout.result.{$result}.description"),
            [
                'outcome' => $outcome,
                'result' => $result,
                'order' => $order,
                'summary' => $this->summaries->fromOrder($order, $locale),
                'retryUrl' => $outcome->retryable ? URL::temporarySignedRoute('billing.pay.start', $order->expires_at ?? now()->addDay(), ['order' => $order->public_id]) : null,
                'newOrderUrl' => route('billing.checkout', ['lang' => $locale]),
                'portalUrl' => match (true) {
                    $customer === null => null,
                    $signedIn => $this->area->url('home', $locale),
                    default => $this->accounts->url('login', $locale),
                },
                'invoiceUrl' => $invoiceUrl,
                'refreshSeconds' => $outcome->shouldRefresh() ? self::REFRESH_SECONDS : null,
            ],
        );
    }
}
