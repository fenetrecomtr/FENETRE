<?php

namespace App\Services\Billing\Subscriptions;

use App\Enums\Billing\CancelReason;
use App\Enums\Billing\CollectionMethod;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\PaymentKind;
use App\Enums\Billing\ReminderKind;
use App\Enums\Billing\SubscriptionStatus;
use App\Jobs\Billing\ChargeRenewal;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Billing\Subscription;
use App\Services\Billing\Fulfillment\BillingNotifier;
use App\Services\Billing\Gateways\FailureCode;
use App\Services\Billing\Gateways\Processing\PaymentRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Başarısız yenileme zinciri (dunning). Takvim `billing.dunning`: başarısızlıktan `retry_days` gün sonra yeniden
 * deneme (kalıcı ret kodunda deneme YOK), son denemeden 2 gün önce son uyarı, `suspend_after_days` sonra `unpaid`
 * (yetkiye yeni uzatma yok), `cancel_after_days` sonra iptal. Başarılı ödeme her aşamada aboneliği `active` yapar
 * (karşılama tarafında). Veri silinmez.
 */
final class DunningService
{
    /** Son denemeden kaç gün önce son uyarı gider. */
    private const FINAL_NOTICE_LEAD_DAYS = 2;

    public function __construct(
        private readonly ReminderService $reminders,
        private readonly SubscriptionService $subscriptions,
        private readonly PaymentRecorder $recorder,
        private readonly BillingNotifier $notifier,
    ) {}

    /** Yenileme ödemesi başarısız oldu (ret ya da ek doğrulama gerekli): abonelik `past_due` olur, deneme sayacı artar. */
    public function recordFailure(Payment $payment, ?string $code): void
    {
        $subscription = $payment->order()->first()?->subscription;

        if ($subscription === null) {
            return;
        }

        DB::transaction(function () use ($subscription, $code, $payment): void {
            $locked = Subscription::query()->lockForUpdate()->findOrFail($subscription->id);

            if (! $locked->status->isLive()) {
                return;
            }

            $locked->forceFill([
                'status' => $locked->status === SubscriptionStatus::Unpaid ? SubscriptionStatus::Unpaid : SubscriptionStatus::PastDue,
                'past_due_since' => $locked->past_due_since ?? CarbonImmutable::now(),
                'renewal_attempts' => $locked->renewal_attempts + 1,
                'last_failure_code' => $code,
            ])->save();

            if ($this->reminders->claim($locked, ReminderKind::PaymentFailed, $locked->renewal_attempts)) {
                $this->notifier->renewalFailed($locked, $this->subscriptions->planName($locked), $payment->amount.' '.$payment->currency->value, (string) $code, 'renewal-failed-'.$locked->public_id.'-'.$locked->renewal_attempts);
            }
        });
    }

    /** Ödeme denemesi yapılamayan (faturayla/kartsız) abonelik dönem sonunu geçti: `past_due` olur ve ilk uyarı gider. */
    public function markPastDue(Subscription $subscription, string $amount): void
    {
        if ($subscription->status !== SubscriptionStatus::Active) {
            return;
        }

        $subscription->forceFill(['status' => SubscriptionStatus::PastDue, 'past_due_since' => CarbonImmutable::now()])->save();

        if ($this->reminders->claim($subscription, ReminderKind::PaymentFailed, 0)) {
            $this->notifier->renewalFailed($subscription, $this->subscriptions->planName($subscription), $amount, 'payment_due', 'renewal-due-'.$subscription->public_id);
        }
    }

    /**
     * Zamanı gelen yeniden deneme, son uyarı, askı ve iptal adımlarını yürütür.
     *
     * @return array{retried: int, suspended: int, cancelled: int, notices: int}
     */
    public function run(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $result = ['retried' => 0, 'suspended' => 0, 'cancelled' => 0, 'notices' => 0];
        $retryDays = array_values((array) config('billing.dunning.retry_days'));

        Subscription::query()
            ->whereIn('status', [SubscriptionStatus::PastDue->value, SubscriptionStatus::Unpaid->value])
            ->whereNotNull('past_due_since')
            ->each(function (Subscription $subscription) use ($now, $retryDays, &$result): void {
                $days = (int) CarbonImmutable::make($subscription->past_due_since)?->diffInDays($now);

                if ($days >= (int) config('billing.dunning.cancel_after_days')) {
                    $this->subscriptions->cancel($subscription, CancelReason::NonPayment, false);
                    $result['cancelled']++;

                    return;
                }

                if ($subscription->status === SubscriptionStatus::PastDue && $days >= (int) config('billing.dunning.suspend_after_days')) {
                    $subscription->forceFill(['status' => SubscriptionStatus::Unpaid])->save();

                    if ($this->reminders->claim($subscription, ReminderKind::Suspended)) {
                        $this->notifier->renewalFailed($subscription, $this->subscriptions->planName($subscription), '', 'suspended', 'renewal-suspended-'.$subscription->public_id);
                    }

                    $result['suspended']++;

                    return;
                }

                if ($subscription->status !== SubscriptionStatus::PastDue) {
                    return;
                }

                if ($retryDays !== [] && $days >= end($retryDays) - self::FINAL_NOTICE_LEAD_DAYS && $this->reminders->claim($subscription, ReminderKind::FinalNotice)) {
                    $this->notifier->renewalFailed($subscription, $this->subscriptions->planName($subscription), '', 'final_notice', 'renewal-final-'.$subscription->public_id);
                    $result['notices']++;
                }

                if ($this->retryDue($subscription, $retryDays, $days) && $this->retry($subscription)) {
                    $result['retried']++;
                }
            });

        return $result;
    }

    /**
     * Müşteri ödeme yöntemini güncelledi: gecikmedeki abonelik takvimi beklemeden yeni yöntemle hemen denenir.
     *
     * @return bool Çekim kuyruğa verildiyse true
     */
    public function retryWithNewMethod(Subscription $subscription): bool
    {
        return $subscription->status === SubscriptionStatus::PastDue
            && $subscription->collection_method === CollectionMethod::ChargeAutomatically
            && $this->retry($subscription);
    }

    /** @param  list<int>  $retryDays */
    private function retryDue(Subscription $subscription, array $retryDays, int $days): bool
    {
        $index = $subscription->renewal_attempts - 1;

        return $subscription->collection_method === CollectionMethod::ChargeAutomatically
            && ! FailureCode::isPermanent($subscription->last_failure_code)
            && $subscription->renewal_attempts >= 1
            && isset($retryDays[$index])
            && $days >= $retryDays[$index];
    }

    /** Açık yenileme siparişi için yeni ödeme denemesi açar ve çekimi kuyruğa verir. */
    private function retry(Subscription $subscription): bool
    {
        $order = Order::query()->where('subscription_id', $subscription->id)->where('type', OrderType::Renewal->value)
            ->whereIn('status', [OrderStatus::Pending->value, OrderStatus::Failed->value])->latest('id')->first();
        $method = $subscription->defaultPaymentMethod;

        if ($order === null || $method === null || $order->payments()->whereIn('status', ['created', 'processing', 'requires_action'])->exists()) {
            return false;
        }

        $payment = $this->recorder->open($order, PaymentKind::Retry, $subscription->gateway, $method);
        ChargeRenewal::dispatch($payment->id);

        return true;
    }
}
