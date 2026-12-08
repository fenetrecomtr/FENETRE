<?php

namespace App\Services\Comms\Mail;

/** Geri dönüş (bounce) iletilerinin düştüğü posta kutusu. Gerçek IMAP bağlantısı ve test sahtesi aynı sözleşmeyi uygular. */
interface InboundMailbox
{
    /** Yapılandırma tamamsa true; değilse çağıran tarafın sessizce atlaması beklenir. */
    public function isConfigured(): bool;

    /** @return list<InboundMail> Okunmamış iletiler (en fazla $limit) */
    public function unread(int $limit): array;

    /** İşlenen iletiyi okundu işaretler (ve varsa işlenmiş klasörüne taşır) ki tekrar okunmasın. */
    public function acknowledge(InboundMail $mail): void;
}
