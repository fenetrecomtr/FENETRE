<?php

namespace App\Services\Billing\Subscriptions;

use App\Enums\Billing\CancelReason;
use App\Enums\Billing\CollectionMethod;
use App\Enums\Billing\ItemKind;
use App\Enums\Billing\ItemStatus;
use App\Enums\Billing\ReminderKind;
use App\Enums\Billing\SubscriptionStatus;
use App\Enums\BillingPeriod;
use App\Models\Billing\BillingProfile;
use App\Models\Billing\Subscription;
use App\Models\Billing\SubscriptionItem;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Services\Billing\Fulfillment\BillingNotifier;
use App\Services\Billing\Fulfillment\EntitlementSync;
use App\Services\Billing\Gateways\GatewayRouter;
use App\Services\Billing\Profiles\BillingProfileResolver;
use App\Services\Licensing\LicenseIssuer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Ücretsiz deneme: ödeme/fatura yoktur; lisans `source=trial` ile deneme bitişine dek geçerlidir. Aynı müşteri,
 * aynı vergi numarası ya da aynı fatura e-postası ikinci deneme alamaz. Deneme içinde ücretli sipariş ödenince
 * karşılama aynı lisansı koruyarak aboneliği ücretliye çevirir.
 */
final class TrialService
{
    /** Deneme bitişinden kaç gün önce hatırlatma gider. */
    private const REMINDER_LEAD_DAYS = 3;

    public function __construct(
        private readonly BillingProfileResolver $profiles,
        private readonly LicenseIssuer $licenses,
        private readonly EntitlementSync $entitlements,
        private readonly GatewayRouter $gateways,
        private readonly ReminderService $reminders,
        private readonly SubscriptionService $subscriptions,
        private readonly BillingNotifier $notifier,
    ) {}

    /** @throws TrialRejected */
    public function start(Customer $customer, Plan $plan, string $currency, BillingPeriod $period): Subscription
    {
        if ($plan->trial_days < 1 || ! $plan->is_active) {
            throw new TrialRejected('Bu planda deneme yok.');
        }

        $price = PlanPrice::query()->where('plan_id', $plan->id)->where('currency', $currency)->where('billing_period', $period->value)->first();

        if ($price === null) {
            throw new TrialRejected('Plan bu para birimi ve dönemde satılmıyor.');
        }

        return DB::transaction(function () use ($customer, $plan, $currency, $period, $price): Subscription {
            $profile = BillingProfile::query()->lockForUpdate()->find($this->profiles->forCustomer($customer)->id);

            if ($this->trialUsed($profile)) {
                throw new TrialRejected('Deneme daha önce kullanılmış.');
            }

            $now = CarbonImmutable::now();
            $end = $now->addDays($plan->trial_days);
            $license = $this->licenses->issue($customer, $plan, ['source' => 'trial', 'expires_at' => $end]);

            $subscription = new Subscription;
            $subscription->forceFill([
                'customer_id' => $customer->id,
                'license_id' => $license->id,
                'currency' => $currency,
                'billing_period' => $period,
                'status' => SubscriptionStatus::Trialing,
                'collection_method' => CollectionMethod::SendInvoice,
                'gateway' => $this->gateways->keyForCurrency($currency),
                'started_at' => $now,
                'trial_ends_at' => $end,
                'current_period_start' => $now,
                'current_period_end' => $end,
            ])->save();

            (new SubscriptionItem)->forceFill([
                'subscription_id' => $subscription->id, 'kind' => ItemKind::Plan, 'plan_id' => $plan->id, 'quantity' => 1,
                'unit_amount' => $price->amount, 'status' => ItemStatus::Active, 'added_at' => $now,
            ])->save();

            $profile->forceFill(['trial_consumed_at' => $now])->save();
            $this->entitlements->syncSubscription($subscription);

            return $subscription;
        });
    }

    /** Süresi dolan ve ücretliye dönmemiş denemeleri sonlandırır. */
    public function expireEnded(?CarbonImmutable $now = null): int
    {
        $count = 0;

        Subscription::query()->where('status', SubscriptionStatus::Trialing->value)->where('trial_ends_at', '<=', $now ?? now())
            ->each(function (Subscription $subscription) use (&$count): void {
                $this->subscriptions->expire($subscription);
                $subscription->forceFill(['cancel_reason' => CancelReason::TrialEnded])->save();
                $count++;
            });

        return $count;
    }

    /** Bitişine {@see REMINDER_LEAD_DAYS} gün kalan denemeler için bir kez hatırlatma gönderir. */
    public function remindEnding(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();
        $sent = 0;

        Subscription::query()->where('status', SubscriptionStatus::Trialing->value)
            ->whereBetween('trial_ends_at', [$now, $now->addDays(self::REMINDER_LEAD_DAYS)])
            ->each(function (Subscription $subscription) use (&$sent): void {
                if ($this->reminders->claim($subscription, ReminderKind::TrialEnding)) {
                    $this->notifier->renewalUpcoming($subscription, $this->subscriptions->planName($subscription), '');
                    $sent++;
                }
            });

        return $sent;
    }

    /** Aynı müşteri, aynı vergi numarası ya da aynı fatura e-postası deneme kullanmışsa true. */
    private function trialUsed(BillingProfile $profile): bool
    {
        return $profile->trial_consumed_at !== null
            || BillingProfile::query()->whereNotNull('trial_consumed_at')->where('id', '!=', $profile->id)
                ->where(fn ($query) => $query
                    ->when($profile->tax_id !== null, fn ($q) => $q->where('tax_id', $profile->tax_id))
                    ->when($profile->invoice_email !== null, fn ($q) => $q->orWhere('invoice_email', $profile->invoice_email)))
                ->when($profile->tax_id === null && $profile->invoice_email === null, fn ($q) => $q->whereRaw('1 = 0'))
                ->exists();
    }
}
