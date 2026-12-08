<?php

namespace App\Filament\Resources\Comms\Messages\Pages;

use App\Filament\Resources\Comms\Messages\Actions\MessageActions;
use App\Filament\Resources\Comms\Messages\OutboundMessageResource;
use Filament\Resources\Pages\ViewRecord;

class ViewOutboundMessage extends ViewRecord
{
    protected static string $resource = OutboundMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [MessageActions::resend(), MessageActions::revealRecipient(), MessageActions::suppress()];
    }
}
