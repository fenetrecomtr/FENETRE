<?php

namespace App\Services\Comms;

use App\Models\Comms\OutboundMessage;
use App\Services\Comms\Preferences\UnsubscribeLinkSigner;

/**
 * Giden e-postanın ortak başlıkları: izleme (`X-Message-Ref`), otomatik ileti işareti ve — yalnız kapatılabilir
 * kategorilerde (ürün, pazarlama) bilinen bir müşteri/kişiye giderken — `List-Unsubscribe` ile RFC 8058 tek tıkla çıkış.
 * Zorunlu (işlemsel) iletilere çıkış başlığı konmaz: alıcı onları kapatamaz.
 */
class MailHeaders
{
    public function __construct(private readonly UnsubscribeLinkSigner $signer) {}

    /** @return array<string, string> */
    public function for(OutboundMessage $message): array
    {
        $headers = ['X-Message-Ref' => $message->public_id, 'Auto-Submitted' => 'auto-generated'];

        $type = UnsubscribeLinkSigner::contactType($message->recipient_type);

        if ($type === null || $message->recipient_id === null || ! $message->category->isUnsubscribable()) {
            return $headers;
        }

        return $headers + [
            'List-Unsubscribe' => '<'.$this->signer->oneClickUrl($type, (int) $message->recipient_id, $message->category, $message->locale).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ];
    }
}
