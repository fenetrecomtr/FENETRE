<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\ItemKind;
use App\Enums\BillingPeriod;
use App\Models\Billing\Order;
use App\Models\Billing\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OrderItem> */
class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'kind' => ItemKind::Plan,
            'description' => fake()->words(3, true),
            'billing_period' => BillingPeriod::Monthly,
            'quantity' => 1,
            'unit_amount' => '100.0000',
            'discount_amount' => '0.0000',
            'net_amount' => '100.0000',
            'tax_rate' => '20.0000',
            'tax_amount' => '20.0000',
            'total' => '120.0000',
            'sort_order' => 0,
        ];
    }
}
