<?php

namespace App\Filament\Resources\Support\Mailboxes\Pages;

use App\Filament\Resources\Support\Mailboxes\SupportMailboxResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSupportMailboxes extends ListRecords
{
    protected static string $resource = SupportMailboxResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
