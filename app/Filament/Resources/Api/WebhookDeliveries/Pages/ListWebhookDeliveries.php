<?php

namespace App\Filament\Resources\Api\WebhookDeliveries\Pages;

use App\Filament\Resources\Api\WebhookDeliveries\WebhookDeliveryResource;
use Filament\Resources\Pages\ListRecords;

class ListWebhookDeliveries extends ListRecords
{
    protected static string $resource = WebhookDeliveryResource::class;
}
