<?php

namespace App\Filament\Resources\Support\Mailboxes\Pages;

use App\Filament\Resources\Support\Mailboxes\Actions\MailboxActions;
use App\Filament\Resources\Support\Mailboxes\SupportMailboxResource;
use App\Support\Security\SudoMode;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditSupportMailbox extends EditRecord
{
    protected static string $resource = SupportMailboxResource::class;

    protected function getHeaderActions(): array
    {
        return [MailboxActions::testConnection(), MailboxActions::rotateSecret(), DeleteAction::make(), RestoreAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! SudoMode::verify($data)) {
            $this->halt();
        }

        unset($data['sudo_password']);

        return $data;
    }
}
