<?php

namespace Database\Factories\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationCategory;
use App\Models\Comms\ContactPreference;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ContactPreference> */
class ContactPreferenceFactory extends Factory
{
    protected $model = ContactPreference::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'contact_type' => ContactPreference::TYPE_CUSTOMER,
            'contact_id' => fake()->numberBetween(1, 100000),
            'category' => NotificationCategory::Product,
            'channel' => MessageChannel::Mail,
            'is_subscribed' => false,
            'consent_source' => 'preferences_page',
        ];
    }
}
