<?php

namespace App\Services\Support\Notifications;

use App\Auth\Permission;
use App\Models\Support\SupportMailbox;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Destek altyapısının yöneticilere gidecek operasyonel uyarıları (panel içi bildirim): pasifleşen posta kutusu,
 * gelen-posta seli, IMAP klasörünün sıfırlanması. Her uyarı tekilleştirilir; alıcılar `support_mailboxes.manage` iznine sahip
 * etkin kullanıcılardır. Bildirim ileti içeriği taşımaz; yalnız kutu adı ve (sel için) gönderen adresi görünür.
 */
class SupportAdminAlerts
{
    /** Aynı uyarının tekrar gönderilmesini engelleyen süre (saniye). */
    private const DEDUPE_SECONDS = 3600;

    /** Ardışık hata nedeniyle kutu pasifleşti: gelen postalar artık okunmuyor. */
    public function mailboxDisabled(SupportMailbox $mailbox): void
    {
        $this->send('mailbox_disabled:'.$mailbox->getKey(), 'support_inbound.alerts.mailbox_disabled', ['mailbox' => $mailbox->name, 'error' => (string) $mailbox->last_error]);
    }

    /** IMAP sunucusu klasörün UIDVALIDITY değerini değiştirdi: izleme noktası sıfırlandı. */
    public function mailboxReset(SupportMailbox $mailbox): void
    {
        $this->send('mailbox_reset:'.$mailbox->getKey().':'.$mailbox->uid_validity, 'support_inbound.alerts.mailbox_reset', ['mailbox' => $mailbox->name]);
    }

    /** Bir gönderenin iletileri sel sınırı nedeniyle sessizce yok sayılıyor. */
    public function inboundFlood(SupportMailbox $mailbox, string $sender): void
    {
        $this->send('flood:'.$mailbox->getKey().':'.hash('sha256', $sender), 'support_inbound.alerts.inbound_flood', ['mailbox' => $mailbox->name, 'sender' => $sender]);
    }

    /** @param  array<string, string>  $replace */
    private function send(string $dedupe, string $key, array $replace): void
    {
        if (! Cache::add('support:admin-alert:'.hash('sha256', $dedupe), 1, self::DEDUPE_SECONDS)) {
            return;
        }

        foreach ($this->recipients() as $user) {
            // Alıcının arayüz diliyle üretilir.
            Notification::make()
                ->warning()
                ->title(__($key.'.title', $replace, $user->locale))
                ->body(__($key.'.body', $replace, $user->locale))
                ->sendToDatabase($user);
        }
    }

    /** @return Collection<int, User> */
    private function recipients(): Collection
    {
        return User::query()->where('is_active', true)->get()->filter(fn (User $user): bool => $user->hasPermission(Permission::SupportMailboxesManage))->values();
    }
}
