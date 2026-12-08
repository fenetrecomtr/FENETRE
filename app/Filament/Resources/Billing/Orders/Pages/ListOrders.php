<?php

namespace App\Filament\Resources\Billing\Orders\Pages;

use App\Filament\Actions\SavedFilterActions;
use App\Filament\Resources\Billing\Orders\Actions\OrderActions;
use App\Filament\Resources\Billing\Orders\OrderResource;
use Filament\Resources\Pages\ListRecords;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SavedFilterActions::make('billing.orders'),
            OrderActions::create(),
        ];
    }
}
