<?php

namespace App\Rules;

use App\Services\Webhooks\WebhookUrlGuard;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * SMTP/IMAP sunucu adının iç ağa (loopback, özel aralık, bulut meta veri, `localhost`) işaret etmesini engeller:
 * panelden girilen ana makine adı parola ile birlikte bağlantı kurulan yer olduğundan SSRF ve parola sızıntısı yoludur.
 * Yalnız doğrudan IP girişleri ve yerel adlar denetlenir; ad çözümleme zamanı (DNS) denetimi bağlantı katmanındadır.
 * Geliştirmede iç ağ sunucusu gerekiyorsa `comms.settings.allow_private_hosts` açılır.
 */
class PublicMailHost implements ValidationRule
{
    /** Her zaman yerel sayılan ad son ekleri. */
    private const LOCAL_SUFFIXES = ['.local', '.internal', '.localhost', '.lan', '.home.arpa'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value) || config('comms.settings.allow_private_hosts')) {
            return;
        }

        $host = strtolower(trim((string) $value));

        $isLocalName = $host === 'localhost' || collect(self::LOCAL_SUFFIXES)->contains(fn (string $suffix): bool => str_ends_with($host, $suffix));
        $isPrivateIp = filter_var($host, FILTER_VALIDATE_IP) !== false && ! (new WebhookUrlGuard)->isPublic($host);

        // Tamsayı/onaltılık IP kısaltmaları (örn. `2130706433`, `0x7f000001`) adres olarak yorumlanabilir: reddedilir.
        $isObfuscatedIp = preg_match('/^(0x[0-9a-f]+|\d+)$/', $host) === 1;

        if ($isLocalName || $isPrivateIp || $isObfuscatedIp) {
            $fail(__('comms_security.private_host'));
        }
    }
}
