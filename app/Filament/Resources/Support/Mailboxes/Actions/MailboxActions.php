<?php

namespace App\Filament\Resources\Support\Mailboxes\Actions;

use App\Enums\Support\MailboxDriver;
use App\Filament\Resources\Support\Mailboxes\SupportMailboxResource;
use App\Models\Support\SupportMailbox;
use App\Services\Support\Inbound\Exceptions\MailboxReadFailed;
use App\Services\Support\Inbound\MailboxReader;
use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/** Posta kutusu kayıt eylemleri: bağlantı sınama (IMAP) ve webhook anahtarı yenileme (sudo). */
final class MailboxActions
{
    /** IMAP kutusuna bağlanmayı dener; hiçbir ileti okunmaz ya da işlenmez. */
    public static function testConnection(): Action
    {
        return Action::make('testConnection')
            ->label(__('support_panel.mailboxes.test_connection'))
            ->icon(Heroicon::OutlinedSignal)
            ->color('gray')
            ->visible(fn (SupportMailbox $record): bool => $record->driver === MailboxDriver::Imap && ! $record->trashed())
            ->action(function (SupportMailbox $record): void {
                abort_unless(SupportMailboxResource::canEdit($record), 403);

                try {
                    app(MailboxReader::class)->fetchNew($record, PHP_INT_MAX, 1);
                } catch (MailboxReadFailed) {
                    Notification::make()->danger()->title(__('support_panel.mailboxes.test_failed'))->send();

                    return;
                }

                Notification::make()->success()->title(__('support_panel.mailboxes.test_ok'))->send();
            });
    }

    /** Webhook anahtarını yeniler; eski anahtar anında geçersiz olur. Yeni değer bir kez gösterilir. */
    public static function rotateSecret(): Action
    {
        return Action::make('rotateSecret')
            ->label(__('support_panel.mailboxes.rotate_secret'))
            ->icon(Heroicon::OutlinedKey)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(__('support_panel.mailboxes.rotate_secret_help'))
            ->visible(fn (SupportMailbox $record): bool => $record->driver === MailboxDriver::Webhook && ! $record->trashed())
            ->schema(SudoMode::fields())
            ->action(function (SupportMailbox $record, array $data): void {
                abort_unless(SupportMailboxResource::canEdit($record), 403);

                if (! SudoMode::verify($data)) {
                    return;
                }

                $secret = Str::random(48);
                $record->forceFill(['webhook_secret' => $secret])->save();

                Notification::make()->success()->title(__('support_panel.mailboxes.secret_title'))->body(__('support_panel.mailboxes.secret_body', ['secret' => $secret]))->persistent()->send();
            });
    }
}
