<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\CollectionMethod;
use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\SubscriptionStatus;
use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Models\Billing\Subscription;
use Database\Factories\Billing\Concerns\CreatesCustomers;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Subscription> */
class SubscriptionFactory extends Factory
{
    use CreatesCustomers;

    protected $model = Subscription::class;

    public function definition(): array
    {
        $start = now()->startOfDay();

        return [
            'customer_id' => fn (): int => self::newCustomerId(),
            'currency' => Currency::TRY,
            'billing_period' => BillingPeriod::Monthly,
            'status' => SubscriptionStatus::Active,
            'collection_method' => CollectionMethod::SendInvoice,
            'gateway' => GatewayKey::Fake,
            'started_at' => $start,
            'current_period_start' => $start,
            'current_period_end' => $start->copy()->addMonth(),
        ];
    }
}
