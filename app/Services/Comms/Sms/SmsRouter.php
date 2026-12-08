<?php

namespace App\Services\Comms\Sms;

use App\Services\Comms\Transport\SmsGatewayManager;

/**
 * Hedef numaranın ülke çağrı koduna göre SMS sağlayıcısı seçer (`comms.sms.default_driver = auto` iken).
 *
 * Kural sırası: (1) çağrı koduna bağlı yönlendirme (`comms.sms.routes`, örn. `90 => netgsm`); (2) tek bir gerçek sağlayıcı
 * yapılandırılmışsa her numara ona gider; (3) yurt dışı için `comms.sms.international_driver`; (4) ilk yapılandırılmış sağlayıcı.
 * Seçilen sağlayıcı yapılandırılmamışsa kural atlanır (yapılandırılmamış sağlayıcıya gönderim denenmez). Hiç sağlayıcı yoksa
 * `log` sürücüsü döner (üretimde `DevOnlyDriverGuard` onu reddeder).
 */
class SmsRouter
{
    /** Yönlendirilebilir gerçek sağlayıcılar (öncelik sırasıyla). */
    private const PROVIDERS = ['netgsm', 'twilio'];

    public function __construct(private readonly SmsGatewayManager $gateways) {}

    /** E.164 numara için sürücü adı. */
    public function route(string $e164): string
    {
        $configured = $this->configured();

        if ($configured === []) {
            return 'log';
        }

        $code = PhoneNormalizer::make()->countryCode($e164);
        $routed = $code !== null ? ((array) config('comms.sms.routes', []))[(string) $code] ?? null : null;

        if (is_string($routed) && in_array($routed, $configured, true)) {
            return $routed;
        }

        if (count($configured) === 1) {
            return $configured[0];
        }

        $international = (string) config('comms.sms.international_driver');

        return in_array($international, $configured, true) ? $international : $configured[0];
    }

    /** Varsayılan (numarasız) sağlayıcı: bakiye sorgusu ve rapor çekme gibi işler için ilk yapılandırılmış sürücü. */
    public function primary(): string
    {
        return $this->configured()[0] ?? 'log';
    }

    /**
     * Yapılandırması eksiksiz sağlayıcılar.
     *
     * @return list<string>
     */
    public function configured(): array
    {
        return array_values(array_filter(
            self::PROVIDERS,
            fn (string $name): bool => $this->gateways->has($name) && $this->gateways->driver($name)->validateConfiguration() === [],
        ));
    }
}
