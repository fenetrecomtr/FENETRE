<?php

namespace App\Filament\Resources\Billing\Refunds\Pages;

use App\Filament\Resources\Billing\Refunds\RefundResource;
use Filament\Resources\Pages\ListRecords;

class ListRefunds extends ListRecords
{
    protected static string $resource = RefundResource::class;
}
