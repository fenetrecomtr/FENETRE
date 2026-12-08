<?php

namespace App\Filament\Resources\Billing\Disputes\Pages;

use App\Filament\Resources\Billing\Disputes\PaymentDisputeResource;
use Filament\Resources\Pages\ListRecords;

class ListPaymentDisputes extends ListRecords
{
    protected static string $resource = PaymentDisputeResource::class;
}
