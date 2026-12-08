<?php

namespace Database\Factories\Cms;

use App\Enums\Cms\FormKey;
use App\Models\Cms\FormSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FormSubmission> */
class FormSubmissionFactory extends Factory
{
    protected $model = FormSubmission::class;

    public function definition(): array
    {
        return [
            'form_key' => FormKey::Contact,
            'locale' => config('locales.default'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'message' => fake()->paragraph(),
            'consent_version' => 'v1',
            'consented_at' => now(),
            'ip_hash' => FormSubmission::digest(fake()->ipv4()),
            'user_agent' => 'Test',
        ];
    }
}
