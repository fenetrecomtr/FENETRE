<?php

namespace Database\Factories\Comms;

use App\Models\Comms\UserNotificationPreference;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UserNotificationPreference> */
class UserNotificationPreferenceFactory extends Factory
{
    protected $model = UserNotificationPreference::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'event' => 'monitoring.installation_down',
            'channel' => 'database',
            'is_enabled' => false,
        ];
    }
}
