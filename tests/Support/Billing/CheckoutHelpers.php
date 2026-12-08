<?php

namespace Tests\Support\Billing;

use App\Models\Billing\Order;
use App\Services\Billing\Checkout\CheckoutLinks;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/** Ödeme sayfası testlerinin ortak veri ve adres üreticileri. */
final class CheckoutHelpers
{
    /**
     * Geçerli bir "siparişi tamamla" gövdesi (TR alıcı, TRY, aylık).
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function payload(string $planCode, array $overrides = []): array
    {
        return array_merge([
            'action' => 'place',
            'lang' => 'tr',
            'plan' => $planCode,
            'period' => 'monthly',
            'currency' => 'TRY',
            'country' => 'TR',
            'name' => 'Örnek Yazılım A.Ş.',
            'email' => 'alici@example.test',
            'tax_id' => '1234567890',
            'tax_office' => 'Kadıköy',
            'city' => 'İstanbul',
            'postal_code' => '34710',
            'address' => 'Örnek Mah. Deneme Sok. No: 1',
            'accept_terms' => '1',
            'checkout_token' => (string) Str::ulid(),
            'rendered_at' => Crypt::encryptString((string) now()->subMinute()->getTimestamp()),
        ], $overrides);
    }

    /** Sipariş için imzalı dönüş adresi (belirteç dahil). */
    public static function returnUrl(Order $order): string
    {
        return app(CheckoutLinks::class)->returnUrl($order);
    }

    /** Sağlayıcı oturum başvurusu verilen siparişin son ödemesi. */
    public static function sessionOf(Order $order): string
    {
        return (string) $order->payments()->latest('id')->value('provider_session_ref');
    }

    /** Süresi dolmuş imzalı adres. */
    public static function expiredUrl(string $route, array $parameters): string
    {
        return URL::temporarySignedRoute($route, now()->subMinute(), $parameters);
    }
}
