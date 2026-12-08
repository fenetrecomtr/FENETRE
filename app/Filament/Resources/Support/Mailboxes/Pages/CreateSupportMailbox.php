<?php

namespace App\Filament\Resources\Support\Mailboxes\Pages;

use App\Enums\Support\MailboxDriver;
use App\Filament\Resources\Support\Mailboxes\SupportMailboxResource;
use App\Models\Support\SupportMailbox;
use App\Support\Security\SudoMode;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateSupportMailbox extends CreateRecord
{
    protected static string $resource = SupportMailboxResource::class;

    /** Oluşturulurken üretilen webhook anahtarı; yalnız bu istekte bir kez gösterilir. */
    private ?string $generatedSecret = null;

    /** Kimlik bilgisi içeren kayıt sudo ister; webhook anahtarı sunucuda üretilir (kullanıcı belirlemez). */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! SudoMode::verify($data)) {
            $this->halt();
        }

        unset($data['sudo_password']);

        if (($data['driver'] ?? null) === MailboxDriver::Webhook->value) {
            $this->generatedSecret = Str::random(48);
            $data['webhook_secret'] = $this->generatedSecret;
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->generatedSecret === null || ! $this->getRecord() instanceof SupportMailbox) {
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
