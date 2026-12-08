<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Billing\Requests\PortalSubscriptionRequest;
use App\Http\Responses\PortalPageRenderer;
use App\Models\Billing\Subscription;
use App\Services\Accounts\CustomerAreaUrls;
use App\Services\Billing\Checkout\CheckoutRejected;
use App\Services\Billing\Checkout\PayerBrowser;
use App\Services\Billing\Checkout\PaymentSessionOpener;
use App\Services\Billing\Portal\PortalOverview;
use App\Services\Billing\Portal\PortalSubscriptionCards;
use App\Services\Billing\Portal\PortalSubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Müşteri alanı abonelik sekmesi ve eylemleri: dönem sonunda iptal, vazgeçme, plan değişikliği, ödeme yöntemi güncelleme.
 * Hedef abonelik her seferinde oturumdaki müşteriye ait olmalıdır (aksi halde 404); işi `SubscriptionService` yapar.
 */
final class PortalSubscriptionController extends BillingController
{
    public function __construct(
        private readonly PortalPageRenderer $pages,
        private readonly PortalSubscriptionCards $cards,
        private readonly PortalOverview $overview,
        private readonly PortalSubscriptionService $subscriptions,
        private readonly PaymentSessionOpener $sessions,
        private readonly PayerBrowser $payers,
        private readonly CustomerAreaUrls $area,
    ) {}

    /** Abonelik sekmesi: canlı abonelikler eylemleriyle, bitmiş abonelikler özet olarak. */
    public function show(Request $request): Response
    {
        $customer = CurrentCustomer::of($request);

        return $this->pages->account($request, 'subscription', 'billing.portal.subscription', __('site_customer_area.subscription.title'), [
            'subscriptions' => $this->cards->live($customer),
            'ended' => $this->cards->ended($customer),
        ]);
    }

    public function cancel(PortalSubscriptionRequest $request): RedirectResponse
    {
        $subscription = $this->subscriptionFor($request);
        $this->subscriptions->cancelAtPeriodEnd($subscription, $request->filled('note') ? (string) $request->input('note') : null);

        return $this->done(__('site_customer_area.flash.cancelled'));
    }

    public function resume(PortalSubscriptionRequest $request): RedirectResponse
    {
        $subscription = $this->subscriptionFor($request);

        try {
            $this->subscriptions->resume($subscription);
        } catch (CheckoutRejected $rejected) {
            return $this->failed($rejected);
        }

        return $this->done(__('site_customer_area.flash.resumed'));
    }

    /**
     * Plan değişikliği iki adımlıdır (betiksiz): ilk gönderim yalnız onay sayfasını gösterir (mevcut plan, yeni plan, tutar,
     * yürürlük tarihi); değişiklik ancak onay formuyla ve gösterilen tutar hâlâ geçerliyse uygulanır.
     */
    public function changePlan(PortalSubscriptionRequest $request): RedirectResponse|Response
    {
        $subscription = $this->subscriptionFor($request);
        $code = (string) $request->input('plan');

        try {
            $preview = $this->subscriptions->previewPlanChange($subscription, $code);

            if (! $request->boolean('confirm') || (string) $request->input('expected') !== $preview['expected']) {
                return $this->pages->account($request, 'subscription', 'billing.portal.plan-confirm', __('site_customer_area.plan_confirm.title'), [
                    'subscription' => $subscription->public_id,
                    'preview' => $preview,
                    'changed' => $request->boolean('confirm'),
                ]);
            }

            $order = $this->subscriptions->changePlan($subscription, $code);

            // Yükseltmede fark ödenir: ödeme oturumu açılır; diğer değişiklikler ödeme gerektirmez.
            if ($order !== null) {
                $session = $this->sessions->open($order);
                $this->payers->remember($request->session(), $order);

                return redirect()->away($session->url, 303);
            }
        } catch (CheckoutRejected $rejected) {
            return $this->failed($rejected);
        }

        return $this->done(__('site_customer_area.flash.'.($preview['revert'] ? 'plan_kept' : 'plan_scheduled')));
    }

    public function paymentMethod(PortalSubscriptionRequest $request): RedirectResponse
    {
        $subscription = $this->subscriptionFor($request);

        try {
            $url = $this->subscriptions->startPaymentMethodSetup(
                CurrentCustomer::of($request),
                $subscription,
                $this->area->url('return'),
                $this->area->url('subscription'),
            );
        } catch (CheckoutRejected $rejected) {
            return $this->failed($rejected);
        }

        return redirect()->away($url, 303);
    }

    /** Sağlayıcı sayfasından dönüş: yöntem sağlayıcı onayıyla (webhook) kaydedilir; müşteri bilgilendirilir. */
    public function paymentMethodReturn(): RedirectResponse
    {
        return redirect()->away($this->area->url('subscription'))->with('notice', __('site_customer_area.flash.method_submitted'));
    }

    private function subscriptionFor(PortalSubscriptionRequest $request): Subscription
    {
        return $this->overview->subscription(CurrentCustomer::of($request), (string) $request->input('subscription')) ?? abort(404);
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->away($this->area->url('subscription'))->with('notice', $message);
    }

    private function failed(CheckoutRejected $rejected): RedirectResponse
    {
        return redirect()->away($this->area->url('subscription'))->withErrors([$rejected->field => $rejected->translated()]);
    }
}
