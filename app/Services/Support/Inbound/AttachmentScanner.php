<?php

namespace App\Services\Support\Inbound;

use Illuminate\Container\Attributes\Bind;

/**
 * Ek içeriği tarama kancası. Varsayılan uygulama imza/sezgi tabanlıdır; gerçek bir antivirüs istemcisi (ör. soket)
 * bu arayüzü uygulayıp `SupportServiceProvider` içinde bağlanarak değiştirilir.
 */
#[Bind(SignatureAttachmentScanner::class)]
interface AttachmentScanner
{
    /** Şüpheli ise kısa neden kodu (ör. `eicar`), temizse null. */
    public function inspect(string $content): ?string;
}
