<?php

namespace App\Services\Comms\Mail;

use Illuminate\Http\Request;

/**
 * E-posta sağlayıcısı webhook adaptörü sözleşmesi. Önce `verify` imzayı/belirteci doğrular (başarısızsa istek
 * hiç işlenmez), sonra `parse` gövdeyi ortak `MailEvent` listesine çevirir. Tanınmayan olay türleri atlanır.
 */
interface MailEventParser
{
    /** Rota parametresindeki sağlayıcı adı (örn. `mailgun`). */
    public function name(): string;

    /** İstek gerçekten bu sağlayıcıdan mı geliyor? Yapılandırma eksikse her zaman false (kapalı başarısızlık). */
    public function verify(Request $request): bool;

    /** @return list<MailEvent> */
    public function parse(Request $request): array;
}
