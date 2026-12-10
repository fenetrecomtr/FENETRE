<?php

namespace App\Filament\Resources\Support\Mailboxes\Pages;

use App\Enums\Support\MailboxDriver;
use App\Filament\Resources\Support\Mailboxes\Actions\MailboxActions;
use App\Filament\Resources\Support\Mailboxes\SupportMailboxResource;
use App\Models\Support\SupportMailbox;
use App\Support\Security\SudoMode;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Str;

class EditSupportMailbox extends EditRecord
{
    protected static string $resource = SupportMailboxResource::class;

    protected function getHeaderActions(): array
    {
        return [MailboxActions::testConnection(), MailboxActions::rotateSecret(), DeleteAction::make(), RestoreAction::make()];
    }

    /** Kayıtta üretilen webhook anahtarı (sürücü IMAP'ten webhook'a çevrildiğinde); yalnız bu istekte bir kez gösterilir. */
    private ?string $generatedSecret = null;

    /** Sürücü webhook'a çevrilip kayıtta anahtar yoksa, oluşturmadaki gibi sunucuda anahtar üretilir. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! SudoMode::verify($data)) {
            $this->halt();
        }

        unset($data['sudo_password']);

        $record = $this->getRecord();

        if (($data['driver'] ?? null) === MailboxDriver::Webhook->value && $record instanceof SupportMailbox && blank($record->webhook_secret)) {
            $this->generatedSecret = Str::random(48);
            $data['webhook_secret'] = $this->generatedSecret;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->generatedSecret === null) {
            return;
        }

        Notification::make()
            ->success()
            ->title(__('support_panel.mailboxes.secret_title'))
            ->body(__('support_panel.mailboxes.secret_body', ['secret' => $this->generatedSecret]))
            ->persistent()
            ->send();
    }
}
