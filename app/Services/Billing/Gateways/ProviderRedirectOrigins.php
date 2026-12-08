<?php

namespace App\Services\Billing\Gateways;

/**
 * Ödeme akışının tarayıcıyı yönlendirdiği sağlayıcı kökenleri. Chromium `form-action` yönergesini POST sonrası yönlendirmeye
 * de uygular; köken İçerik Güvenliği Politikasına yapılandırmadan türetilmezse "öde" düğmesi sessizce çalışmaz.
 *
 * Etkin sağlayıcı: `billing.gateway_routes` içinde yer alan ve anahtarları tanımlı olan. Köken önce açık ayardan
 * (`billing.gateways.{sağlayıcı}.redirect_origin`), yoksa API adresinden bilinen eşlemeyle bulunur. Yalnız yapılandırma
 * okunur (veritabanı yok): her herkese açık yanıtta çağrılır.
 */
final class ProviderRedirectOrigins
{
    /** Sağlayıcı => etkin sayılması için gereken anahtarlar. */
    private const CREDENTIALS = [
        'stripe' => ['secret_key'],
        'iyzico' => ['api_key', 'secret_key'],
    ];

    /** iyzico API ana makinesi => barındırılan ödeme sayfasının kökeni. */
    private const IYZICO_PAGES = [
        'api.iyzipay.com' => 'https://cpp.iyzipay.com',
        'sandbox-api.iyzipay.com' => 'https://sandbox-cpp.iyzipay.com',
    ];

    /** @return list<string> Etkin sağlayıcıların yönlendirme kökenleri. */
    public function origins(): array
    {
        return array_values(array_unique(array_filter(array_map($this->origin(...), $this->active()))));
    }

    /** @return list<string> Etkin olduğu halde yönlendirme kökeni türetilemeyen sağlayıcılar. */
    public function unresolved(): array
    {
        return array_values(array_filter($this->active(), fn (string $provider): bool => $this->origin($provider) === null));
    }

    /** @return list<string> */
    private function active(): array
    {
        $routed = array_keys((array) config('billing.gateway_routes'));

        return array_values(array_filter(array_keys(self::CREDENTIALS), fn (string $provider): bool => in_array($provider, $routed, true)
            && collect(self::CREDENTIALS[$provider])->every(fn (string $key): bool => filled(config("billing.gateways.{$provider}.{$key}")))));
    }

    private function origin(string $provider): ?string
    {
        $configured = (string) config("billing.gateways.{$provider}.redirect_origin");

        if ($configured !== '') {
            return $this->normalize($configured);
        }

        if ($provider !== 'iyzico') {
            return null;
        }

        return self::IYZICO_PAGES[(string) parse_url((string) config('billing.gateways.iyzico.base_url'), PHP_URL_HOST)] ?? null;
    }

    /** Adresten yalnız köken (şema + ana makine + kapı); geçersiz değer null. */
    private function normalize(string $url): ?string
    {
        $parts = parse_url($url);
        $scheme = $parts['scheme'] ?? '';
        $host = $parts['host'] ?? '';

        if (! in_array($scheme, ['https', 'http'], true) || preg_match('/^[a-z0-9.\-]+$/i', $host) !== 1) {
            return null;
        }

        return $scheme.'://'.$host.(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
