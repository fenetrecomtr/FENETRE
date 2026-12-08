<?php

namespace Database\Factories\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Models\Comms\NotificationRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<NotificationRule> */
class NotificationRuleFactory extends Factory
{
    protected $model = NotificationRule::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'event' => NotificationEvent::MonitoringInstallationDown,
            'audience_type' => NotificationRule::TYPE_ROLE,
            'audience_role' => 'admin',
            'channel' => MessageChannel::Database,
            'is_enabled' => true,
            'is_locked' => false,
        ];
    }
}
