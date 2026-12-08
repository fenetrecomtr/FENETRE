<?php

namespace App\Filament\Resources\Billing\Orders\Pages;

use App\Filament\Resources\Billing\Orders\Actions\OrderActions;
use App\Filament\Resources\Billing\Orders\OrderResource;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            OrderActions::payLink(),
            OrderActions::manualPayment(),
            OrderActions::refulfill(),
            OrderActions::cancel(),
        ];
    }
}
