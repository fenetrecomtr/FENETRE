<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\CouponDuration;
use App\Enums\Billing\CouponScope;
use App\Enums\Billing\CouponType;
use App\Models\Billing\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Coupon> */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->lexify('KUPON????'),
            'name' => fake()->words(2, true),
            'type' => CouponType::Percent,
            'percent_off' => '10.00',
            'duration' => CouponDuration::Once,
            'applies_to' => CouponScope::Order,
            'max_per_customer' => 1,
            'first_order_only' => false,
            'is_active' => true,
        ];
    }

    public function percent(string $percent): static
    {
        return $this->state(['type' => CouponType::Percent, 'percent_off' => $percent]);
    }

    /**
     * Sabit tutarlı kupon: verilen para birimi => indirim tutarı eşlemesi.
     *
     * @param  array<string, string>  $amounts
     */
    public function fixed(array $amounts): static
    {
        return $this->state(['type' => CouponType::Fixed, 'percent_off' => null])
            ->afterCreating(function (Coupon $coupon) use ($amounts): void {
                foreach ($amounts as $currency => $amount) {
                    $coupon->amounts()->create(['currency' => $currency, 'amount_off' => $amount]);
                }
            });
    }
}
