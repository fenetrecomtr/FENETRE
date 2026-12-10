<?php

namespace App\Filament\Resources\Billing\Subscriptions\Pages;

use App\Filament\Actions\SavedFilterActions;
use App\Filament\Resources\Billing\Subscriptions\Actions\SubscriptionActions;
use App\Filament\Resources\Billing\Subscriptions\SubscriptionResource;
use Filament\Resources\Pages\ListRecords;

class ListSubscriptions extends ListRecords
{
    protected static string $resource = SubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return [SubscriptionActions::startTrial(), SavedFilterActions::make('billing.subscriptions')];
    }
}
