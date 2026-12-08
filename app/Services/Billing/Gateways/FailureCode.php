<?php

namespace App\Services\Billing\Gateways;

/**
 * Sağlayıcıya özgü ret kodlarını sağlayıcıdan bağımsız koda indirger ve kalıcı retleri ayırt eder.
 * Kalıcı ret (süresi dolmuş/kayıp kart) yeniden denemeyle düzelmez; abonelik sahibinden yöntem güncellemesi beklenir.
 */
final class FailureCode
{
    public const CARD_EXPIRED = 'card_expired';

    public const LOST_CARD = 'lost_card';

    public const INSUFFICIENT_FUNDS = 'insufficient_funds';

    public const CARD_DECLINED = 'card_declined';

    public const AUTHENTICATION_REQUIRED = 'authentication_required';

    public const GATEWAY_UNAVAILABLE = 'gateway_unavailable';

    /** @var list<string> */
    private const PERMANENT = [self::CARD_EXPIRED, self::LOST_CARD];

    /** @var array<string, string> Sağlayıcı kodu => normalleştirilmiş kod */
    private const MAP = [
        'expired_card' => self::CARD_EXPIRED,
        'card_expired' => self::CARD_EXPIRED,
        'lost_card' => self::LOST_CARD,
        'stolen_card' => self::LOST_CARD,
        'pickup_card' => self::LOST_CARD,
        'insufficient_funds' => self::INSUFFICIENT_FUNDS,
        'authentication_required' => self::AUTHENTICATION_REQUIRED,
    ];

    /** Ham sağlayıcı kodunu normalleştirir; tanınmayan kod genel ret sayılır. */
    public static function normalize(?string $providerCode): string
    {
        $key = strtolower(trim((string) $providerCode));

        return self::MAP[$key] ?? self::CARD_DECLINED;
    }

    /** Yeniden denemenin anlamsız olduğu kalıcı ret mi? */
    public static function isPermanent(?string $code): bool
    {
        return $code !== null && in_array($code, self::PERMANENT, true);
    }
}
