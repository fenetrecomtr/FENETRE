<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\ItemKind;
use App\Enums\Billing\ItemStatus;
use App\Models\Billing\Subscription;
use App\Models\Billing\SubscriptionItem;
use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SubscriptionItem> */
class SubscriptionItemFactory extends Factory
{
    protected $model = SubscriptionItem::class;

    public function definition(): array
    {
        return [
            'subscription_id' => Subscription::factory(),
            'kind' => ItemKind::Module,
            'module_id' => fn (): int => Module::query()->create(['key' => fake()->unique()->lexify('mod_????????'), 'name' => ['tr' => 'Modül'], 'is_active' => true])->id,
            'quantity' => 1,
            'unit_amount' => '100.0000',
            'status' => ItemStatus::Active,
            'added_at' => now(),
        ];
    }
}
