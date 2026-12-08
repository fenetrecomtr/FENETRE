<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\ReminderKind;
use App\Models\Billing\BillingReminder;
use App\Models\Billing\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BillingReminder> */
class BillingReminderFactory extends Factory
{
    protected $model = BillingReminder::class;

    public function definition(): array
    {
        return [
            'subscription_id' => Subscription::factory(),
            'kind' => ReminderKind::RenewalUpcoming,
            'attempt' => 0,
            'period_start' => now()->toDateString(),
            'scheduled_for' => now(),
            'channel' => 'mail',
        ];
    }
}
