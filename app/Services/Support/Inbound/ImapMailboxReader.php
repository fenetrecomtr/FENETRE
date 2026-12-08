<?php

namespace App\Services\Support\Inbound;

use App\Models\Support\SupportMailbox;
use App\Services\Support\Inbound\Exceptions\MailboxReadFailed;
use Throwable;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Connection\Protocols\ImapProtocol;

/**
 * IMAP sürücüsü (`webklex/laravel-imap`, saf PHP; `ext-imap` gerekmez).
 *
 * Klasör salt-okunur açılır (EXAMINE) ve ileti gövdesi `RFC822` ile alınır; ileti sunucuda silinmez ya da taşınmaz,
 * ilerleme kutunun `last_uid` değeriyle izlenir. Kimlik bilgileri yalnız bellekte kullanılır, günlüğe yazılmaz.
 */
class ImapMailboxReader implements MailboxReader
{
    public function __construct(private readonly UidValidityTracker $validity) {}

    public function fetchNew(SupportMailbox $mailbox, int $afterUid, int $limit): array
    {
        try {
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

            $messages = [];

            foreach ($uids as $uid) {
                $messages[] = new RawMailboxMessage($uid, (string) $connection->fetch(['RFC822'], $uid)->data());
            }

            $client->disconnect();

            return $messages;
        } catch (Throwable $exception) {
            throw MailboxReadFailed::because(class_basename($exception), $exception);
        }
    }
}
