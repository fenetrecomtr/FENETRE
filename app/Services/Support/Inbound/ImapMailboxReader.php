<?php

namespace App\Services\Support\Inbound;

use App\Models\Support\SupportMailbox;
use App\Services\Comms\Transport\MailHostGuard;
use App\Services\Support\Inbound\Exceptions\MailboxReadFailed;
use Throwable;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Connection\Protocols\ImapProtocol;

/**
 * IMAP sürücüsü (`webklex/laravel-imap`, saf PHP; `ext-imap` gerekmez).
 *
 * Klasör salt-okunur açılır (EXAMINE) ve ileti gövdesi `RFC822` ile alınır; ileti sunucuda silinmez ya da taşınmaz,
 * ilerleme kutunun `last_uid` değeriyle izlenir. Kimlik bilgileri yalnız bellekte kullanılır, günlüğe yazılmaz.
 *
 * Bellek koruması: gövdeler indirilmeden önce tek bir `FETCH (RFC822.SIZE)` ile boyutlar alınır; `max_raw_bytes`'ı
 * aşan ileti hiç indirilmez (yalnız boyutuyla işaretlenir). İndirilen toplam bayt da `batch_max_bytes` ile
 * sınırlanır; bütçe dolunca parti biter, kalan iletiler sonraki yoklamada (UID sırası korunarak) okunur.
 */
class ImapMailboxReader implements MailboxReader
{
    public function __construct(private readonly UidValidityTracker $validity) {}

    public function fetchNew(SupportMailbox $mailbox, int $afterUid, int $limit): array
    {
        $client = null;

        try {
            // Parola göndermeden önce sunucu adının genel bir adrese çözüldüğü doğrulanır (UnsafeMailHost fırlatır).
            app(MailHostGuard::class)->assertPublic((string) $mailbox->host);

            $client = (new ClientManager)->make([
                'host' => (string) $mailbox->host,
                'port' => (int) ($mailbox->port ?: 993),
                'encryption' => $mailbox->encryption ?: 'ssl',
                'validate_cert' => true,
                'username' => (string) $mailbox->username,
                'password' => (string) $mailbox->password,
                'protocol' => 'imap',
                'timeout' => (int) config('support.inbound.poll.connect_timeout', 15),
            ]);

            $client->connect();
            $connection = $client->getConnection();

            if (! $connection instanceof ImapProtocol) {
                throw MailboxReadFailed::because('unsupported_protocol');
            }

            $state = $connection->examineFolder($mailbox->folder ?: 'INBOX')->data();
            $afterUid = $this->validity->reconcile($mailbox, is_array($state) && isset($state['uidvalidity']) ? (string) $state['uidvalidity'] : null, $afterUid);

            $found = array_map('intval', $connection->search(['UID', ($afterUid + 1).':*'])->array());
            // `N:*` aralığı N büyükse son iletiyi de döndürür; yalnız gerçekten yeni olanlar alınır.
            $uids = array_values(array_unique(array_filter($found, fn (int $uid): bool => $uid > $afterUid)));
            sort($uids);
            $uids = array_slice($uids, 0, $limit);

            return $this->download($connection, $uids);
        } catch (MailboxReadFailed $exception) {
            // Kendi nedenini taşıyan hata yeniden sarılmaz (neden kodu kaybolmasın).
            throw $exception;
        } catch (Throwable $exception) {
            throw MailboxReadFailed::because(class_basename($exception), $exception);
        } finally {
            // Hata yolunda da bağlantı kapatılır; kapatma hatası asıl sonucu bozmaz.
            try {
                $client?->disconnect();
            } catch (Throwable) {
            }
        }
    }

    /**
     * Gövdeleri boyut ve bayt bütçesi gözeterek indirir.
     *
     * @param  list<int>  $uids  Artan sırada
     * @return list<RawMailboxMessage>
     */
    private function download(ImapProtocol $connection, array $uids): array
    {
        if ($uids === []) {
            return [];
        }

        $maxBytes = (int) config('support.inbound.max_raw_bytes');
        $budget = (int) config('support.inbound.poll.batch_max_bytes');
        // webklex `sizes()`: UID => RFC822.SIZE; sunucu bir UID için boyut döndürmediyse o ileti normal indirilir.
        $sizes = (array) $connection->sizes($uids)->data();
        $messages = [];
        $downloaded = 0;

        foreach ($uids as $uid) {
            $size = isset($sizes[$uid]) ? (int) $sizes[$uid] : null;

            if ($size !== null && $size > $maxBytes) {
                $messages[] = new RawMailboxMessage($uid, '', $size);

                continue;
            }

            // Bütçe dolduysa dur (ilk ileti her zaman alınır: tek ileti sınırı zaten `max_raw_bytes`).
            if ($messages !== [] && $downloaded + ($size ?? 0) > $budget) {
                break;
            }

            $raw = (string) $connection->fetch(['RFC822'], $uid)->data();
            $downloaded += strlen($raw);
            $messages[] = new RawMailboxMessage($uid, $raw);
        }

        return $messages;
    }
}
