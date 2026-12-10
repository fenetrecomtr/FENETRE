<?php

namespace App\Services\Billing\Fulfillment;

use App\Enums\Comms\NotificationEvent;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Billing\Subscription;
use App\Models\Customer;
use App\Services\Billing\Ledger\ReconcileResult;
use App\Services\Comms\NotificationDispatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Faturalama olaylarının bildirim köprüsü: kanal, tercih, bastırma ve şablon mantığı `NotificationDispatcher`'dadır;
 * burada yalnız olay bağlamı (alıcı müşteri, şablon değişkenleri, tekilleştirme anahtarı) hazırlanır.
 * Dağıtım hatası asıl iş akışını bozmaz (dağıtıcı hatayı günlüğe yazar).
 */
class BillingNotifier
{
    public function __construct(private readonly NotificationDispatcher $dispatcher) {}

    /** Ödeme alındı (müşteriye makbuz). */
    public function paymentSucceeded(Payment $payment, Order $order, ?string $invoiceNumber): void
    {
        $this->send(NotificationEvent::PaymentSucceeded, $order->customer, $payment, [
            'payment.amount' => $this->amount($payment->amount, $payment->currency->value),
            'invoice.number' => $invoiceNumber ?? '',
            'order.number' => (string) $order->number,
        ], 'payment-succeeded-'.$payment->public_id);
    }

    /** Tek seferlik ödeme başarısız (yenileme dışı). */
    public function paymentFailed(Payment $payment, Order $order): void
    {
        $this->send(NotificationEvent::PaymentFailed, $order->customer, $payment, [
            'payment.amount' => $this->amount($payment->amount, $payment->currency->value),
            'reason' => (string) $payment->failure_code,
        ], 'payment-failed-'.$payment->public_id);
    }

    /** Tutar/para birimi uyuşmazlığı ve inceleme gerektiren ödemeler (yöneticilere). */
    public function paymentNeedsReview(Payment $payment, Order $order, string $expectedAmount): void
    {
        $this->send(NotificationEvent::PaymentMismatch, $order->customer, $payment, [
            'provider' => $payment->gateway->value,
            'order.number' => (string) $order->number,
            'expected_amount' => $expectedAmount,
            'received_amount' => $this->amount($payment->amount, $payment->currency->value),
        ], 'payment-review-'.$payment->public_id.'-'.$payment->review_reason);
    }

    /** Defter bakiyesi belgelerden hesaplanan beklenen alacakla uyuşmuyor (yöneticilere; otomatik düzeltme yapılmaz). */
    public function ledgerDrift(Customer $customer, string $currency, ReconcileResult $result): void
    {
        $this->send(NotificationEvent::PaymentLedgerDrift, $customer, $customer, [
            'currency' => $currency,
            'expected_amount' => $this->amount($result->expected, $currency),
            'actual_amount' => $this->amount($result->actual, $currency),
            'drift' => $this->amount($result->drift, $currency),
        ], 'ledger-drift-'.$customer->id.'-'.$currency.'-'.$result->drift.'-'.now()->toDateString());
    }

    public function paymentRefunded(Payment $payment, Order $order, string $amount, ?string $invoiceNumber): void
    {
        $this->send(NotificationEvent::PaymentRefunded, $order->customer, $payment, [
            'payment.amount' => $this->amount($amount, $payment->currency->value),
            'invoice.number' => $invoiceNumber ?? '',
        ], 'payment-refunded-'.$payment->public_id.'-'.$amount);
    }

    /** Geçersiz imzalı istek yöneticiye en çok saatte bir bildirilir: imzasız istek seli yönetici gelen kutusunu doldurmasın. */
    public function webhookInvalid(string $provider): void
    {
        RateLimiter::attempt('billing-webhook-invalid-notice:'.$provider, 1, fn () => $this->dispatcher->dispatch(NotificationEvent::PaymentWebhookInvalid, ['data' => ['provider' => $provider]]), 3600);
    }

    public function renewalUpcoming(Subscription $subscription, string $planName, string $amount): void
    {
        $this->send(NotificationEvent::SubscriptionRenewalUpcoming, $subscription->customer, $subscription, [
            'plan.name' => $planName,
            'subscription.renews_at' => $subscription->current_period_end->toDateString(),
            'payment.amount' => $amount,
        ], 'renewal-upcoming-'.$subscription->public_id.'-'.$subscription->current_period_end->toDateString());
    }

    /** Deneme bitişi hatırlatması: deneme yenilenmez, süre dolunca erişim kapanır; müşteri plan satın almaya yönlendirilir. */
    public function trialEnding(Subscription $subscription, string $planName): void
    {
        $endsAt = $subscription->trial_ends_at?->toDateString() ?? '';

        $this->send(NotificationEvent::SubscriptionTrialEnding, $subscription->customer, $subscription, [
            'plan.name' => $planName,
            'subscription.trial_ends_at' => $endsAt,
        ], 'trial-ending-'.$subscription->public_id.'-'.$endsAt);
    }

    /** Yenileme tahsilatı başarısız / son uyarı / askı: sebep kodu şablonda gösterilir. */
    public function renewalFailed(Subscription $subscription, string $planName, string $amount, string $reason, string $dedupe): void
    {
        $this->send(NotificationEvent::SubscriptionRenewalFailed, $subscription->customer, $subscription, [
            'plan.name' => $planName,
            'payment.amount' => $amount,
            'reason' => $reason,
        ], $dedupe);
    }

    public function renewed(Subscription $subscription, string $planName, string $amount): void
    {
        $this->send(NotificationEvent::SubscriptionRenewed, $subscription->customer, $subscription, [
            'plan.name' => $planName,
            'subscription.renews_at' => $subscription->current_period_end->toDateString(),
            'payment.amount' => $amount,
        ], 'renewed-'.$subscription->public_id.'-'.$subscription->current_period_end->toDateString());
    }

    public function cancelled(Subscription $subscription, string $planName): void
    {
        $this->send(NotificationEvent::SubscriptionCancelled, $subscription->customer, $subscription, [
            'plan.name' => $planName,
            'subscription.ends_at' => ($subscription->ended_at ?? $subscription->current_period_end)->toDateString(),
        ], 'cancelled-'.$subscription->public_id);
    }

    /**
     * @param  array<string, string>  $data
     */
    private function send(NotificationEvent $event, ?Customer $customer, Model $subject, array $data, string $dedupe): void
    {
        $this->dispatcher->dispatch($event, [
            'customer' => $customer,
            'subject' => $subject,
            'data' => $data + ['customer.name' => (string) $customer?->name],
            'dedupe' => $dedupe,
        ]);
    }

    private function amount(string $amount, string $currency): string
    {
        return $amount.' '.$currency;
    }
}
