<?php

namespace App\Services\Support\Inbound;

use App\Models\Support\SupportMailbox;
use App\Services\Support\Inbound\Exceptions\MailboxReadFailed;
use Illuminate\Container\Attributes\Bind;

/** Posta kutusundan yeni ileti okuyan sürücü sözleşmesi (üretimde IMAP; testlerde sahte uygulama). */
#[Bind(ImapMailboxReader::class)]
interface MailboxReader
{
    /**
     * UID'si `$afterUid` değerinden büyük iletileri artan sırada, en çok `$limit` adet döndürür.
     *
     * @return list<RawMailboxMessage>
     *
     * @throws MailboxReadFailed
     */
    public function fetchNew(SupportMailbox $mailbox, int $afterUid, int $limit): array;
}
