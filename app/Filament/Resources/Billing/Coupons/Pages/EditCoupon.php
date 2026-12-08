<?php

namespace App\Filament\Resources\Billing\Coupons\Pages;

use App\Filament\Resources\Billing\Coupons\CouponResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCoupon extends EditRecord
{
    protected static string $resource = CouponResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
