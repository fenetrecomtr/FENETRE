<?php

namespace Database\Factories\Support;

use App\Enums\Support\AssignmentStrategy;
use App\Models\Support\SupportQueue;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<SupportQueue> */
class SupportQueueFactory extends Factory
{
    protected $model = SupportQueue::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = rtrim(fake()->unique()->sentence(2, false), '.');

        return [
            'name' => ['tr' => $name],
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'is_default' => false,
            'is_active' => true,
            'assignment_strategy' => AssignmentStrategy::Manual,
            'sort' => 0,
        ];
    }

    public function default(): static
    {
        return $this->state(['is_default' => true]);
    }

    public function strategy(AssignmentStrategy $strategy): static
    {
        return $this->state(['assignment_strategy' => $strategy]);
    }
}
