<?php

namespace Tests\Contract\Support;

/**
 * ERP lisans istemcisinin cevaplara uyguladığı kabul kuralları (sözleşme sabitleri).
 *
 * Değerler sözleşmeden elle yazılmıştır; sunucunun `config('licensing')` değerlerinden OKUNMAZ. Böylece sunucu
 * yapılandırması yanlışlıkla gevşetilse bile doğrulayıcı farkı yakalar.
 */
final class ClientRules
{
    /** Normal uçlarda sunucu ile istemci saati arasında kabul edilen fark (saniye). */
    public const CLOCK_SKEW = 86_400;

    /** Paket indirme cevabında kabul edilen saat farkı (saniye). */
    public const DOWNLOAD_CLOCK_SKEW = 300;

    /** İstemcinin sunucuya sorduğu en uzun anahtar ve en uzun alan adı. */
    public const MAX_KEY_LENGTH = 512;

    public const MAX_DOMAIN_LENGTH = 190;

    public const MAX_PACKAGE_BYTES = 2_147_483_648;

    public const VERSION_PATTERN = '/^\d+\.\d+\.\d+\z/';

    public const SHA256_PATTERN = '/^[a-f0-9]{64}\z/';

    /** Sunucunun üretebileceği tek durum değerleri; `pending` istemciye özgüdür, sunucu ASLA üretmez. */
    public const STATUSES = ['active', 'invalid', 'expired', 'domain_mismatch', 'suspended'];

    /** Beş uç: eylem adı => istemcinin gönderdiği ek alan. */
    public const ACTIONS = [
        'activate' => null,
        'check' => null,
        'module/request' => 'module',
        'update/check' => 'version',
        'update/download' => 'version',
    ];

    /** Cevapta eylem adının yankılanmasının zorunlu olduğu (içinde `/` geçen) uçlar. */
    public static function bindsAction(string $action): bool
    {
        return str_contains($action, '/');
    }

    /** İstemcinin eylem için kabul ettiği saat farkı. */
    public static function skewFor(string $action): int
    {
        return $action === 'update/download' ? self::DOWNLOAD_CLOCK_SKEW : self::CLOCK_SKEW;
    }
}
