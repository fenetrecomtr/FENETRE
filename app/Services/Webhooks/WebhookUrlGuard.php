<?php

namespace App\Services\Webhooks;

use App\Services\Api\ApiOptions;
use Closure;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Webhook hedef adresi için SSRF koruması. Kurallar:
 *  - yalnız `https` (yerel/test ortamında `http` de); kullanıcı bilgisi (`user:pass@`) yasak;
 *  - ana makine adı çözülür ve ÇÖZÜLEN HER IP genel (yönlendirilebilir) olmalıdır: loopback, özel ağ, link-local,
 *    paylaşılan (CGNAT), bulut meta veri (`169.254.169.254`), IPv6 loopback/ULA/link-local, IPv4-uyumlu (`::a.b.c.d`) ve IPv4-eşlemeli biçimleri reddedilir;
 *  - üretimde yalnız 443 ve 8443 portları;
 *  - isteği atan kod, çözülen IP'ye bağlanır (`ResolvedTarget`): çözümleme ile bağlantı arasında DNS değişse bile hedef değişmez.
 * Yönlendirme takibi teslimat tarafında kapalıdır.
 */
class WebhookUrlGuard
{
    /** Genel olmayan ya da hizmet dışı aralıklar (yerleşik filtreye ek olarak). */
    private const BLOCKED_RANGES = [
        '0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12',
        '192.0.0.0/24', '192.0.2.0/24', '192.168.0.0/16', '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24',
        '224.0.0.0/4', '240.0.0.0/4',
        '::/96', '::1/128', '100::/64', '2001::/32', '2001:db8::/32', '2002::/16', '64:ff9b:1::/48', 'fc00::/7', 'fe80::/10', 'ff00::/8',
    ];

    /** Üretimde izinli portlar. */
    private const ALLOWED_PORTS = [443, 8443];

    /** @var Closure(string): list<string> */
    private readonly Closure $resolver;

    /**
     * @param  (Closure(string): list<string>)|null  $resolver  Ana makine adı -> IP listesi; testlerde sahte çözümleyici verilir.
     */
    public function __construct(?Closure $resolver = null)
    {
        $this->resolver = $resolver ?? $this->systemResolver(...);
    }

    /**
     * Adresi doğrular ve bağlanılacak hedefi döndürür.
     *
     * @throws UnsafeWebhookUrl
     */
    public function resolve(string $url): ResolvedTarget
    {
        $insecureAllowed = ApiOptions::webhookAllowInsecureTargets();
        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            throw new UnsafeWebhookUrl('malformed');
        }

        $scheme = strtolower($parts['scheme']);

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new UnsafeWebhookUrl('userinfo');
        }

        if ($scheme !== 'https' && ! ($scheme === 'http' && $insecureAllowed)) {
            throw new UnsafeWebhookUrl('scheme');
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        if (! $insecureAllowed && ! in_array($port, self::ALLOWED_PORTS, true)) {
            throw new UnsafeWebhookUrl('port');
        }

        $host = trim(strtolower($parts['host']), '[]');
        $ips = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : ($this->resolver)($host);

        if ($ips === []) {
            throw new UnsafeWebhookUrl('unresolvable');
        }

        if (! $insecureAllowed) {
            foreach ($ips as $ip) {
                if (! $this->isPublic($ip)) {
                    throw new UnsafeWebhookUrl('private_address');
                }
            }
        }

        return new ResolvedTarget($url, $host, $port, $this->preferIpv4($ips));
    }

    /**
     * Bağlanılacak IP: IPv4 önceliklidir. Sunucuda IPv6 çıkışı yoksa ilk kaydın IPv6 olması teslimatı hep
     * başarısız kılar (20 hatada uç kapanır); bu yüzden tüm adresler doğrulandıktan sonra IPv4 seçilir.
     *
     * @param  list<string>  $ips  Boş olmayan, tamamı doğrulanmış adresler
     */
    private function preferIpv4(array $ips): string
    {
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
                return $ip;
            }
        }

        return $ips[0];
    }

    /** IP genel (yönlendirilebilir) bir adres mi? */
    public function isPublic(string $ip): bool
    {
        $ip = $this->unwrapEmbeddedIpv4($ip);

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        return ! IpUtils::checkIp($ip, self::BLOCKED_RANGES);
    }

    /** IPv4-eşlemeli (`::ffff:a.b.c.d`) ve NAT64 (`64:ff9b::a.b.c.d`) IPv6 adreslerini içlerindeki IPv4'e indirger. */
    private function unwrapEmbeddedIpv4(string $ip): string
    {
        $packed = @inet_pton($ip);

        if ($packed === false || strlen($packed) !== 16) {
            return $ip;
        }

        $mapped = str_repeat("\0", 10)."\xff\xff";
        $nat64 = "\x00\x64\xff\x9b".str_repeat("\0", 8);

        if (str_starts_with($packed, $mapped) || str_starts_with($packed, $nat64)) {
            return (string) inet_ntop(substr($packed, 12));
        }

        return $ip;
    }

    /**
     * Sistem DNS çözümleyicisi: A ve AAAA kayıtlarının tamamı.
     *
     * @return list<string>
     */
    private function systemResolver(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];
        $ips = [];

        foreach ($records as $record) {
            $ip = $record['ip'] ?? $record['ipv6'] ?? null;

            if (is_string($ip)) {
                $ips[] = $ip;
            }
        }

        return array_values(array_unique($ips));
    }
}
