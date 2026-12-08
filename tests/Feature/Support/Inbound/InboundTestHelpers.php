<?php

namespace Tests\Feature\Support\Inbound;

use App\Enums\Support\MailboxDriver;
use App\Models\Support\SupportMailbox;
use App\Models\Support\SupportQueue;
use Tests\Feature\Support\SupportTestHelpers;

/** Gelen e-posta testlerinin ortak yardımcıları (fikstür okuma, kutu kurulumu). */
final class InboundTestHelpers
{
    /** `fixtures/` altındaki .eml dosyasını okur; `{{ANAHTAR}}` yer tutucularını değiştirir. */
    public static function fixture(string $name, array $replace = []): string
    {
        $raw = (string) file_get_contents(__DIR__.'/fixtures/'.$name);

        foreach ($replace as $key => $value) {
            $raw = str_replace('{{'.$key.'}}', $value, $raw);
        }

        return $raw;
    }

    /**
     * Alıcı sunucunun `Authentication-Results` başlığını (hizalı DMARC geçişi) iletinin başına ekler: gönderen kimliği
     * kanıtlanmış sayılır. Başlıksız bırakılan ileti "doğrulanmamış" gönderendir.
     */
    public static function authenticated(string $raw, string $result = 'dmarc=pass header.from=customer.example.test; spf=pass smtp.mailfrom=customer.example.test'): string
    {
        return "Authentication-Results: mx.desk.example.net; {$result}\r\n".$raw;
    }

    public static function mailbox(?SupportQueue $queue = null, string $address = 'help@desk.example.net'): SupportMailbox
    {
        $queue ??= SupportTestHelpers::defaultQueue();

        return SupportMailbox::query()->create([
            'name' => 'Help desk',
            'driver' => MailboxDriver::Imap,
            'address' => $address,
            'queue_id' => $queue->getKey(),
            'host' => 'imap.example.test',
            'port' => 993,
            'encryption' => 'ssl',
            'username' => 'help',
            'password' => 'not-a-real-secret',
            'folder' => 'INBOX',
            'is_active' => true,
        ]);
    }
}
