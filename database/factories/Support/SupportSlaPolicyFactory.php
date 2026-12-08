<?php

namespace Database\Factories\Support;

use App\Enums\Support\TicketPriority;
use App\Models\Support\SupportSlaPolicy;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SupportSlaPolicy> */
class SupportSlaPolicyFactory extends Factory
{
    protected $model = SupportSlaPolicy::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'is_default' => false,
            'use_business_hours' => true,
            'warning_percent' => 80,
            'is_active' => true,
        ];
    }

    public function default(): static
    {
        return $this->state(['is_default' => true]);
    }

    public function calendarTime(): static
    {
        return $this->state(['use_business_hours' => false]);
    }

    /**
     * Dört önceliğin hedeflerini (dakika) birlikte oluşturur.
     *
     * @param  array<string, array{0: int, 1: int}>  $targets  Öncelik değeri => [ilk yanıt, çözüm]
     */
    public function withTargets(array $targets = []): static
    {
        $targets += [
            TicketPriority::Low->value => [480, 4320],
            TicketPriority::Normal->value => [240, 2880],
            TicketPriority::High->value => [120, 1440],
            TicketPriority::Urgent->value => [60, 480],
        ];

        return $this->afterCreating(function (SupportSlaPolicy $policy) use ($targets): void {
            foreach ($targets as $priority => [$firstResponse, $resolution]) {
                $policy->targets()->create(['priority' => $priority, 'first_response_minutes' => $firstResponse, 'resolution_minutes' => $resolution]);
            }
        });
    }
}
