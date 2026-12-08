<?php

namespace App\Services\Monitoring\Probe;

use App\Enums\Monitoring\ProbeFailure;
use App\Providers\MonitoringServiceProvider;

/**
 * Sunucu tarafı istek sahteciliğine (SSRF) karşı koruma: denetlenecek alan adı güvenilmez girdidir.
 *
 * Alan adını biz çözeriz ve bağlantıyı çözülen IP'ye sabitleriz (DNS yeniden bağlama saldırısı olmaz).
 * Çözülen adreslerden BİRİ bile genel internet dışındaysa (özel ağ, geri döngü, bulut meta veri uçları,
 * CGNAT, ayrılmış aralıklar) hedef reddedilir; karışık kayıtlarla filtre aşılamaz.
 */
class SsrfGuard
{
    /** Her zaman iç ağa çözülen ad sonekleri; DNS'e hiç sorulmadan reddedilir. */
    private const INTERNAL_SUFFIXES = ['.localhost', '.local', '.internal', '.localdomain', '.home.arpa'];

    public function __construct(private readonly HostResolver $resolver) {}

    /** @throws ProbeException `blocked_target` veya `dns` */
    public function assertPublicAddress(string $host): ResolvedAddress
    {
        $host = strtolower(rtrim($host, '.'));

        if ($host === '' || $host === 'localhost' || $this->hasInternalSuffix($host)) {
            if (! $this->allowPrivate()) {
                throw new ProbeException(ProbeFailure::BlockedTarget, 'Internal host name rejected.');
            }
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : $this->resolver->resolve($host);

        if ($addresses === []) {
            throw new ProbeException(ProbeFailure::Dns, 'Host name could not be resolved.');
        }

        if (! $this->allowPrivate()) {
            foreach ($addresses as $address) {
                if (! IpRanges::isPublic($address)) {
                    throw new ProbeException(ProbeFailure::BlockedTarget, 'Target resolves to a non-public address.');
                }
            }
        }

        return new ResolvedAddress($host, $this->preferred($addresses));
    }

    /**
     * Özel hedeflere yalnız yerel geliştirmede (ve testte) açık ortam ayarıyla izin verilir. Üretimde ayarın
     * açık olması açılışta hata verir ({@see MonitoringServiceProvider}); staging dahil diğer ortamlarda reddedilir.
     */
    public function allowPrivate(): bool
    {
        return (bool) config('monitoring.allow_private_targets') && app()->environment(['local', 'testing']);
    }

    private function hasInternalSuffix(string $host): bool
    {
        foreach (self::INTERNAL_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * IPv4 varsa onu seçer (IPv6 çıkışı olmayan sunucularda bağlantı sorunu yaşanmaz).
     *
     * @param  list<string>  $addresses
     */
    private function preferred(array $addresses): string
    {
        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
                return $address;
            }
        }

        return $addresses[0];
    }
}
