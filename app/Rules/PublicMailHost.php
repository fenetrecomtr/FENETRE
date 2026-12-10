<?php

namespace App\Rules;

use App\Services\Comms\Transport\MailHostGuard;
use App\Services\Monitoring\Probe\IpRanges;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * SMTP/IMAP sunucu adının iç ağa (loopback, özel aralık, bulut meta veri, `localhost`) işaret etmesini engeller:
 * panelden girilen ana makine adı parola ile birlikte bağlantı kurulan yer olduğundan SSRF ve parola sızıntısı yoludur.
 * Denetlenenler: doğrudan IP girişleri, IP'nin kısa/onaltılık/sekizlik yazımları, yerel adlar ve alan adının çözüldüğü
 * tüm A/AAAA adresleri (`MailHostGuard`). DNS cevabı sonradan değişebileceğinden aynı çözümleme denetimi bağlantıdan hemen
 * önce de yapılır (SMTP taşıyıcısı, genel IMAP kutusu ve destek posta kutusu okuyucusu).
 * Geliştirmede iç ağ sunucusu gerekiyorsa `comms.settings.allow_private_hosts` açılır.
 */
class PublicMailHost implements ValidationRule
{
    /** Her zaman yerel sayılan ad son ekleri. */
    private const LOCAL_SUFFIXES = ['.local', '.internal', '.localhost', '.lan', '.home.arpa'];

    public function __construct(private readonly ?MailHostGuard $guard = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value) || config('comms.settings.allow_private_hosts')) {
            return;
        }

        $host = strtolower(trim((string) $value));

        $isLocalName = $host === 'localhost' || collect(self::LOCAL_SUFFIXES)->contains(fn (string $suffix): bool => str_ends_with($host, $suffix));
        $isValidIp = filter_var($host, FILTER_VALIDATE_IP) !== false;
        $isPrivateIp = $isValidIp && ! IpRanges::isPublic($host);

        // Yalnız sayı bölümlerinden oluşan ama standart IP olmayan yazımlar (`2130706433`, `0x7f000001`, `127.1`,
        // `0177.0.0.1`) çözümleyici tarafından adrese çevrilir: reddedilir.
        $isObfuscatedIp = ! $isValidIp && preg_match('/^(0x[0-9a-f]+|\d+)(\.(0x[0-9a-f]+|\d+))*$/', $host) === 1;

        // Ad çözümleme: herhangi bir kaydı iç ağa giden alan adları (`127.0.0.1.nip.io` gibi) reddedilir.
        $resolvesPrivate = ! $isValidIp && ! $isObfuscatedIp && ! $isLocalName && ($this->guard ?? app(MailHostGuard::class))->resolvesToPrivate($host);

        if ($isLocalName || $isPrivateIp || $isObfuscatedIp || $resolvesPrivate) {
            $fail(__('comms_security.private_host'));
        }
    }
}
