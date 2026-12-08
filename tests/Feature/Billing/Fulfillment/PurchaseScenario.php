<?php

namespace Tests\Feature\Billing\Fulfillment;

use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\PaymentKind;
use App\Enums\Billing\PaymentStatus;
use App\Enums\BillingPeriod;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Billing\Subscription;
use App\Models\Customer;
use App\Models\License;
use App\Models\Module;
use App\Models\Plan;
use App\Services\Billing\Gateways\Data\PaymentSnapshot;
use App\Services\Billing\Gateways\Processing\PaymentProcessor;
use App\Services\Billing\Gateways\Processing\PaymentRecorder;
use App\Services\Billing\Orders\OrderService;
use App\Services\Billing\Orders\PlaceOrderRequest;
use App\Services\Billing\Pricing\QuoteItem;
use App\Services\Comms\DispatchResult;
use App\Services\Comms\NotificationDispatcher;
use Mockery;
use Tests\Support\Billing\BillingFixtures;

/** Gateway/abonelik/karşılama testlerinin ortak senaryo yardımcısı: katalog, sipariş, ödeme ve başarılı ödeme uygulaması. */
final class PurchaseScenario
{
    public Customer $customer;

    public Plan $plan;

    public Module $module;

    public function __construct()
    {
        config([
            'billing.oss.enabled' => false,
            'billing.gateway_routes' => ['fake' => ['TRY', 'EUR', 'USD']],
            'billing.entitlement_grace_days' => 3,
        ]);

        BillingFixtures::taxRate('TR', '20.0000');
        $this->plan = BillingFixtures::plan();
        $this->module = BillingFixtures::module('crm', ['TRY' => ['monthly' => '200.00']]);
        $this->customer = BillingFixtures::customer('TR', '1234567890');
    }

    /** Bildirim dağıtıcısını sahteler ve gönderilen olay anahtarlarını toplar. */
    public static function captureNotifications(): \ArrayObject
    {
        $sent = new \ArrayObject;
        $dispatcher = Mockery::mock(NotificationDispatcher::class);
        $dispatcher->shouldReceive('dispatch')->andReturnUsing(function ($event) use ($sent) {
            $sent[] = is_string($event) ? $event : $event->value;

            return DispatchResult::failure();
        });
        app()->instance(NotificationDispatcher::class, $dispatcher);

        return $sent;
    }

    /** @param  list<QuoteItem>|null  $items */
    public function placeOrder(?array $items = null, OrderType $type = OrderType::NewSubscription, ?Subscription $subscription = null): Order
    {
        return app(OrderService::class)->place(new PlaceOrderRequest(
            $this->customer, 'TRY', BillingPeriod::Monthly, $items ?? [QuoteItem::plan($this->plan->id)], $type, subscription: $subscription,
        ));
    }

    public function openPayment(Order $order, PaymentKind $kind = PaymentKind::Checkout): Payment
    {
        return app(PaymentRecorder::class)->open($order, $kind, GatewayKey::Fake);
    }

    /** Ödemeyi sağlayıcıdan başarılı okunmuş gibi uygular (kayıtlı yöntem belirteci ile). */
    public function succeed(Payment $payment, ?string $methodToken = 'fake_ok', ?string $amount = null): void
    {
        app(PaymentProcessor::class)->apply($payment, new PaymentSnapshot(
            PaymentStatus::Succeeded, $amount ?? $payment->amount, $payment->currency->value,
            'fake_pay_'.$payment->public_id, 'fake_cs_'.$payment->public_id, 'visa', '4242', null, null, null, $methodToken, null, now()->toImmutable(),
            $methodToken === null ? null : 'fake_customer', 12, (int) now()->addYears(2)->format('Y'),
        ));
    }

    /**
     * Yeni abonelik satın alımı: sipariş -> ödeme -> karşılama (kuyruk senkron).
     *
     * @return array{order: Order, payment: Payment, subscription: Subscription, license: License}
     */
    public function purchase(?string $methodToken = 'fake_ok'): array
    {
        $order = $this->placeOrder();
        $payment = $this->openPayment($order);
        $this->succeed($payment, $methodToken);

        $order->refresh();
        $subscription = Subscription::query()->findOrFail($order->subscription_id);

        return ['order' => $order, 'payment' => $payment->refresh(), 'subscription' => $subscription, 'license' => License::query()->findOrFail($subscription->license_id)];
    }
}
