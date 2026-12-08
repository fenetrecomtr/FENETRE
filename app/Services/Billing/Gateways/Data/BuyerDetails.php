<?php

namespace App\Services\Billing\Gateways\Data;

use App\Enums\Billing\TaxIdType;
use App\Models\Billing\Order;

/**
 * Sağlayıcının alıcı doğrulaması/dolandırıcılık skorlaması için istediği kimlik ve adres bilgisi. Sipariş fatura
 * anlık görüntüsünden türetilir; sağlayıcı üst verisine (metadata) KONMAZ, yalnız alıcı alanlarına gider.
 */
final readonly class BuyerDetails
{
    public function __construct(
        public string $id,
        public string $name,
        public string $surname,
        public string $email,
        public ?string $identityNumber,
        public ?string $phone,
        public ?string $address,
        public ?string $city,
        public string $countryCode,
        public ?string $postalCode,
        public ?string $ip,
    ) {}

    /** Sipariş anlık görüntüsünden alıcı; `ip` yoksa siparişi veren isteğin adresi kullanılır. */
    public static function fromOrder(Order $order): self
    {
        [$name, $surname] = self::splitName((string) $order->bill_name);
        $identity = $order->bill_tax_id_type === TaxIdType::TrTckn && $order->bill_tax_id !== null ? $order->bill_tax_id : null;

        return new self(
            (string) ($order->customer->public_id ?? $order->public_id),
            $name,
            $surname,
            (string) $order->bill_email,
            $identity,
            $order->customer?->phone,
            $order->bill_address,
            $order->bill_city,
            (string) ($order->bill_country ?? ''),
            $order->bill_postal_code,
            $order->ip,
        );
    }

    /** @return array{0: string, 1: string} Ad, soyad (tek sözcükte ikisi de aynı sözcüktür) */
    private static function splitName(string $full): array
    {
        $parts = preg_split('/\s+/u', trim($full), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($parts === []) {
            return ['-', '-'];
        }

        if (count($parts) === 1) {
            return [$parts[0], $parts[0]];
        }

        $surname = (string) array_pop($parts);

        return [implode(' ', $parts), $surname];
    }
}
