<?php

namespace App\Filament\Resources\Billing\Payments\Pages;

use App\Filament\Resources\Billing\Payments\Actions\PaymentActions;
use App\Filament\Resources\Billing\Payments\PaymentResource;
use Filament\Resources\Pages\ViewRecord;

class ViewPayment extends ViewRecord
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PaymentActions::sync(),
            PaymentActions::closeReview(),
            PaymentActions::refund(),
        ];
    }
}
