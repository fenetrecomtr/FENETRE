<?php

namespace App\Filament\Resources\Billing\Subscriptions\Pages;

use App\Filament\Resources\Billing\Subscriptions\Actions\SubscriptionActions;
use App\Filament\Resources\Billing\Subscriptions\SubscriptionResource;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ViewRecord;

class ViewSubscription extends ViewRecord
{
    protected static string $resource = SubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SubscriptionActions::changePlan(),
            SubscriptionActions::addModule(),
            SubscriptionActions::removeModule(),
            SubscriptionActions::resume(),
            ActionGroup::make([
                SubscriptionActions::extend(),
                SubscriptionActions::cancel(),
            ]),
        ];
    }
}
