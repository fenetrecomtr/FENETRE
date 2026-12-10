<?php

use App\Models\Billing\Coupon;
use App\Models\License;
use Illuminate\Support\Facades\Schema;

/*
| Gelecekteki tarih tutan sütunlar `DATETIME`'dır: MySQL `TIMESTAMP` 2038-01-19'da biter ve daha ileri bir bitiş
| tarihi (uzun lisans, çok yıllık abonelik) katı kipte kayıt hatası verirdi.
*/

it('stores expiry dates beyond 2038 on licenses and coupons', function () {
    $license = License::factory()->create(['expires_at' => '2099-12-31 10:00:00']);
    $coupon = Coupon::factory()->create(['valid_until' => '2099-12-31 10:00:00']);

    expect($license->refresh()->expires_at?->format('Y-m-d H:i'))->toBe('2099-12-31 10:00')
        ->and($coupon->refresh()->valid_until?->format('Y-m-d H:i'))->toBe('2099-12-31 10:00');
});

it('declares the future date columns as datetime', function (string $table, string $column) {
    expect(Schema::getColumnType($table, $column))->toBe('datetime');
})->with([
    ['licenses', 'expires_at'],
    ['license_modules', 'expires_at'],
    ['coupons', 'valid_until'],
    ['orders', 'period_end'],
    ['subscriptions', 'current_period_end'],
    ['subscriptions', 'next_invoice_at'],
]);
