<?php

namespace App\Services\Comms\Mail;

use App\Services\Comms\Transport\MailHostGuard;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Message;

/**
 * `webklex/laravel-imap` ile geri dönüş kutusunu okur (saf PHP istemci; `ext-imap` gerekmez).
 * Bağlantı bilgisi `comms.mail.inbound` altındadır; ana bilgisayar ya da kullanıcı boşsa kutu yapılandırılmamış sayılır.
 */
class ImapInboundMailbox implements InboundMailbox
{
    private ?Client $client = null;

    /** @var array<string, Message> */
    private array $open = [];

    public function isConfigured(): bool
    {
        return filled(config('comms.mail.inbound.host')) && filled(config('comms.mail.inbound.username'));
    }

    public function unread(int $limit): array
    {
        $folder = $this->connect()->getFolder((string) config('comms.mail.inbound.folder', 'INBOX'));
        $messages = $folder?->query()->unseen()->leaveUnread()->limit($limit)->get() ?? [];
        $mails = [];

        foreach ($messages as $message) {
            $id = (string) $message->getUid();
            $this->open[$id] = $message;
            $mails[] = new InboundMail($id, $message->getHeader()->raw."\r\n\r\n".$message->getRawBody());
        }

        return $mails;
    }

    public function acknowledge(InboundMail $mail): void
    {
        $message = $this->open[$mail->id] ?? null;

        if ($message === null) {
            return;
        }

        $message->setFlag('Seen');
        $processed = config('comms.mail.inbound.processed_folder');

        if (filled($processed)) {
            $message->move((string) $processed);
        }

        unset($this->open[$mail->id]);
    }

    private function connect(): Client
    {
        if ($this->client === null) {
            $config = (array) config('comms.mail.inbound');

            // Parola göndermeden önce sunucu adının genel bir adrese çözüldüğü doğrulanır (UnsafeMailHost fırlatır).
            app(MailHostGuard::class)->assertPublic((string) $config['host']);

            $this->client = (new ClientManager)->make([
                'host' => $config['host'],
                'port' => (int) ($config['port'] ?? 993),
                'encryption' => $config['encryption'] ?? 'ssl',
                'validate_cert' => (bool) ($config['validate_cert'] ?? true),
                'username' => $config['username'],
                'password' => $config['password'] ?? '',
                'protocol' => 'imap',
            ]);
            $this->client->connect();
        }

        return $this->client;
    }
}
