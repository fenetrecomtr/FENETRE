<?php

namespace App\Services\Comms\Transport;

use App\Services\Monitoring\Probe\HostResolver;
use App\Services\Monitoring\Probe\IpRanges;

/**
 * SMTP/IMAP bağlantısından hemen önce sunucu adını çözer ve çözülen HER adresin (A ve AAAA) genel (yönlendirilebilir)
 * olduğunu `IpRanges` ile doğrular; izleme probunun SSRF korumasıyla aynı çözümleyici ve aralık listesi kullanılır.
 * Panel kuralı (`PublicMailHost`) kayıt anını denetler; DNS cevabı sonradan değişebileceğinden asıl güvence bağlantı anındaki
 * bu denetimdir. Parola yalnız doğrulanmış adreslere gider. Çözülemeyen ad engellenmez: bağlantı zaten kurulamaz.
 * Geliştirmede iç ağ sunucusu gerekiyorsa `comms.settings.allow_private_hosts` açılır.
 */
final class MailHostGuard
{
    public function __construct(private readonly HostResolver $resolver) {}

    /** Ad, çözülen adreslerden biri bile genel değilse engellenir mi? (Yapılandırma açıksa hiç engellenmez.) */
    public function resolvesToPrivate(?string $host): bool
    {
        if (blank($host) || config('comms.settings.allow_private_hosts')) {
            return false;
        }

        $host = trim(strtolower((string) $host), '[]');
        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : $this->resolver->resolve($host);

        foreach ($addresses as $address) {
            if (! IpRanges::isPublic($address)) {
                return true;
            }
        }

        return false;
    }

    /** @throws UnsafeMailHost Ad, genel olmayan bir adrese çözülüyorsa. */
    public function assertPublic(?string $host): void
    {
        if ($this->resolvesToPrivate($host)) {
            throw new UnsafeMailHost('blocked_destination');
        }
    }
}
