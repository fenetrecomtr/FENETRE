<?php

namespace App\Filament\Resources\Billing\Coupons\Pages;

use App\Filament\Resources\Billing\Coupons\CouponResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCoupon extends CreateRecord
{
    protected static string $resource = CouponResource::class;
}
