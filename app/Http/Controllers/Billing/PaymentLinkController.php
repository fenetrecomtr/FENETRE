<?php

namespace App\Http\Controllers\Billing;

use App\Enums\Billing\OrderStatus;
use App\Http\Responses\CheckoutPageRenderer;
use App\Models\Billing\Order;
use App\Services\Accounts\AccountUrls;
use App\Services\Billing\Checkout\CheckoutRejected;
use App\Services\Billing\Checkout\CheckoutSummaryPresenter;
use App\Services\Billing\Checkout\PaymentSessionOpener;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * İmzalı ödeme bağlantısı (`/pay/{order}`): e-postayla gönderilen tahsilat bağlantısı ve yeniden deneme. Bağlantı açılınca yalnız
 * sipariş özeti gösterilir; ödeme oturumu "Şimdi Öde" düğmesinin POST'uyla açılır (e-posta tarayıcılarının ön yüklemesi
 * sağlayıcıda oturum açmasın diye). Ödenmiş, süresi dolmuş ya da iptal edilmiş sipariş için düğme yerine durum açıklaması basılır.
 */
final class PaymentLinkController extends BillingController
{
    public function __construct(
        private readonly PaymentSessionOpener $sessions,
        private readonly CheckoutSummaryPresenter $summaries,
        private readonly CheckoutPageRenderer $pages,
        private readonly AccountUrls $accounts,
    ) {}

    public function show(Request $request, Order $order): Response
    {
        $this->useLocale($order->locale);

        return $this->render($request, $order);
    }

    public function start(Request $request, Order $order): RedirectResponse|Response
    {
        $this->useLocale($order->locale);

        try {
            $session = $this->sessions->open($order);
        } catch (CheckoutRejected $rejected) {
            return $this->render($request, $order, $rejected->translated(), 422);
        }

        return redirect()->away($session->url, 303);
    }

    private function render(Request $request, Order $order, ?string $error = null, int $status = 200): Response
    {
        $locale = app()->getLocale();
        $payable = $this->payable($order);

        return $this->pages->render(
            $request,
            'billing.checkout.pay',
            __('site_checkout.page.pay.title'),
            __('site_checkout.page.pay.description'),
            [
                'order' => $order,
                'summary' => $this->summaries->fromOrder($order, $locale),
                'payable' => $payable,
                'reason' => $payable ? null : $this->reason($order),
                'error' => $error,
                'startUrl' => URL::temporarySignedRoute('billing.pay.start', $order->expires_at ?? now()->addDay(), ['order' => $order->public_id]),
                // Tahsilat bağlantısı iletilebilir: sonuç ya da müşteri alanı verisi basılmaz, hesapla giriş istenir.
                'accessUrl' => $this->accounts->url('login', $locale),
                'newOrderUrl' => route('billing.checkout', ['lang' => $locale]),
            ],
            status: $status,
        );
    }

    /** Ödeme düğmesi gösterilir mi? Bekleyen ya da başarısız sipariş, süresi dolmadıkça yeniden ödenebilir. */
    private function payable(Order $order): bool
    {
        return in_array($order->status, [OrderStatus::Pending, OrderStatus::Failed], true)
            && ($order->expires_at === null || $order->expires_at->isFuture());
    }

    /** Ödenemeyen siparişin neden anahtarı (`site_checkout.pay.reasons.*`). */
    private function reason(Order $order): string
    {
        return match (true) {
            $order->status->isPaidOrBeyond() => 'paid',
            $order->status === OrderStatus::Cancelled => 'cancelled',
            default => 'expired',
        };
    }
}
