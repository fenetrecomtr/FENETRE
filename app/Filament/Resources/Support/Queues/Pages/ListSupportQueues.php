<?php

namespace App\Filament\Resources\Support\Queues\Pages;

use App\Filament\Resources\Support\Queues\SupportQueueResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSupportQueues extends ListRecords
{
    protected static string $resource = SupportQueueResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
