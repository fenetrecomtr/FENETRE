<?php

namespace App\Filament\Resources\Billing\WebhookEvents\Pages;

use App\Filament\Resources\Billing\WebhookEvents\PaymentEventResource;
use Filament\Resources\Pages\ListRecords;

class ListPaymentEvents extends ListRecords
{
    protected static string $resource = PaymentEventResource::class;
}
