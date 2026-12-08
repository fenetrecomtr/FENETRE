<?php

namespace App\Contracts\Comms;

use App\Services\Comms\Transport\MailEnvelope;
use App\Services\Comms\Transport\TransportResult;

/**
 * E-posta taşıyıcı sözleşmesi: hazır zarfı dış dünyaya iletir. Sürücü kendi hatasını `TransportResult`
 * olarak bildirir (geçici/kalıcı ayrımıyla); istisna fırlatmak yerine sonuç döndürmesi beklenir.
 * Yeni sürücü `MailTransportManager::register()` ile kaydedilir; sağlayıcıya özgü kod yalnız sürücüde yaşar.
 */
interface MailTransport
{
    /** Sürücü adı (`comms.mail.transports` listesindeki değer). */
    public function name(): string;

    public function send(MailEnvelope $envelope): TransportResult;
}
