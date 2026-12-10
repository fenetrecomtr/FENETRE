<?php

namespace App\Services\Support\Inbound;

use Illuminate\Support\Carbon;

/**
 * Bir gelen e-postanın işleme hattının kullandığı tek biçimi (kaynak ne olursa olsun).
 * Adresler küçük harfe çevrilmiş, `Message-ID` açılı parantezsizdir.
 */
final readonly class InboundMessage
{
    /**
     * @param  list<string>  $to
     * @param  list<string>  $cc
     * @param  list<string>  $references  Açılı parantezsiz ileti kimlikleri.
     * @param  array<string, string>  $headers  Küçük harfli başlık adı => katlanmamış değer.
     * @param  list<InboundAttachment>  $attachments
     */
    public function __construct(
        public string $messageId,
        public string $fromEmail,
        public ?string $fromName,
        public string $subject,
        public string $text,
        public ?string $html,
        public Carbon $receivedAt,
        public array $to = [],
        public array $cc = [],
        public ?string $inReplyTo = null,
        public array $references = [],
        public array $headers = [],
        public array $attachments = [],
        public ?string $returnPath = null,
    ) {}

    /** Küçük harfli ada göre başlık değeri; yoksa null. */
    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    /**
     * Gelen kutusu adresi yönlendirmesi için `To` + `Cc` + `Delivered-To` adresleri.
     *
     * @return list<string>
     */
    public function recipients(): array
    {
        $delivered = array_filter([$this->header('delivered-to'), $this->header('x-original-to')]);

        return array_values(array_unique(array_map('strtolower', [...$this->to, ...$this->cc, ...$delivered])));
    }

    /** Alıcı sunucunun kimlik doğrulama sonucu (güvenilir `authserv-id` listesi `config/support.php`'den). */
    public function authentication(): AuthenticationResults
    {
        return AuthenticationResults::parse($this->header('authentication-results'), array_values(array_filter((array) config('support.inbound.trusted_authserv_ids', []), 'is_string')));
    }

    /** `From` adresi, alıcı sunucunun hizalı geçişiyle kanıtlandı mı? Kanıtlanmamış gönderen "doğrulanmamış" sayılır. */
    public function senderAuthenticated(): bool
    {
        return $this->authentication()->alignedWith($this->fromEmail);
    }
}
