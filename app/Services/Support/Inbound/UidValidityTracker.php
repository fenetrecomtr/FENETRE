<?php

namespace App\Services\Support\Inbound;

use App\Models\Support\SupportMailbox;
use App\Services\Support\Notifications\SupportAdminAlerts;

/**
 * IMAP klasörünün UIDVALIDITY değerini izler. Değer değişmişse (klasör yeniden oluşturuldu/taşındı) eski UID'ler geçersizdir:
 * izleme noktası (`last_uid`) sıfırlanır ve yöneticiye haber verilir. Klasör baştan okunur; daha önce işlenen iletiler
 * `Message-ID` ile "yinelenen" sayılıp atlanır, yeni gelenler kaybolmaz.
 */
class UidValidityTracker
{
    public function __construct(private readonly SupportAdminAlerts $alerts) {}

    /** Sunucunun bildirdiği değeri kaydeder; okumaya başlanacak UID'yi (`$afterUid` ya da 0) döndürür. */
    public function reconcile(SupportMailbox $mailbox, ?string $validity, int $afterUid): int
    {
        if ($validity === null || $validity === $mailbox->uid_validity) {
            return $afterUid;
        }

        $changed = $mailbox->uid_validity !== null;
        $mailbox->forceFill(['uid_validity' => $validity, 'last_uid' => $changed ? null : $mailbox->last_uid])->save();

        if ($changed) {
            $this->alerts->mailboxReset($mailbox);
        }

        return $changed ? 0 : $afterUid;
    }
}
