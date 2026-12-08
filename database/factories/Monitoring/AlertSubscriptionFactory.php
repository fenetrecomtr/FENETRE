<?php

namespace Database\Factories\Monitoring;

use App\Enums\Monitoring\AlertChannel;
use App\Models\Monitoring\AlertSubscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AlertSubscription>
 */
class AlertSubscriptionFactory extends Factory
{
    protected $model = AlertSubscription::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'channel' => AlertChannel::Database,
        ];
    }
}
