<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\OrderSource;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Currency;
use App\Models\Billing\Order;
use Database\Factories\Billing\Concerns\CreatesCustomers;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    use CreatesCustomers;

    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'customer_id' => fn (): int => self::newCustomerId(),
            'type' => OrderType::NewSubscription,
            'status' => OrderStatus::Cart,
            'source' => OrderSource::Checkout,
            'currency' => Currency::TRY,
            'subtotal' => '100.0000',
            'discount_total' => '0.0000',
            'tax_total' => '20.0000',
            'total' => '120.0000',
            'tax_rate' => '20.0000',
            'locale' => config('locales.default'),
        ];
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(fn (): array => ['status' => $status] + ($status === OrderStatus::Cart ? [] : [
            'number' => 'ORD-'.now()->year.'-'.fake()->unique()->numerify('######'),
            'placed_at' => now(),
            'expires_at' => now()->addDay(),
        ]));
    }
}
