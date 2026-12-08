<?php

namespace App\Services\Comms\Transport;

use App\Contracts\Comms\SmsGateway;
use App\Services\Comms\Sms\SmsRouter;
use Closure;
use InvalidArgumentException;

/**
 * SMS sürücü kayıt defteri. Varsayılan sürücü `comms.sms.default_driver` ile seçilir (`fake` günlük sürücüsünün takma adıdır).
 * Varsayılan sürücü `auto` ise hedef numaranın ülke koduna göre sağlayıcı `SmsRouter` ile seçilir.
 */
class SmsGatewayManager
{
    /** @var array<string, Closure(): SmsGateway> */
    private array $factories = [];

    /** @var array<string, SmsGateway> */
    private array $resolved = [];

    /** Yapılandırmada geçen takma adlar. */
    private const ALIASES = ['fake' => 'log'];

    private function isAuto(): bool
    {
        return config('comms.sms.default_driver') === 'auto';
    }

    /** @param  Closure(): SmsGateway  $factory */
    public function register(string $name, Closure $factory): void
    {
        $this->factories[$name] = $factory;
        unset($this->resolved[$name]);
    }

    /** Kurulmuş sürücü nesnelerini atar (kimlik bilgileri değişince bir sonraki gönderim yenisini kurar). */
    public function flush(): void
    {
        $this->resolved = [];
    }

    /** Sürücü kayıtlı mı? */
    public function has(string $name): bool
    {
        return isset($this->factories[self::ALIASES[$name] ?? $name]);
    }

    /**
     * Kayıtlı sürücü adları.
     *
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->factories);
    }

    /**
     * Bu numaraya gönderecek sürücü: varsayılan sürücü `auto` ise numaranın ülke koduna göre yönlendirilir,
     * değilse her numara varsayılan sürücüye gider.
     */
    public function driverFor(string $e164): SmsGateway
    {
        return $this->driver($this->isAuto() ? app(SmsRouter::class)->route($e164) : null);
    }

    public function driver(?string $name = null): SmsGateway
    {
        $name ??= $this->isAuto() ? app(SmsRouter::class)->primary() : (string) config('comms.sms.default_driver');
        $name = self::ALIASES[$name] ?? $name;
        $factory = $this->factories[$name] ?? throw new InvalidArgumentException("Kayıtsız SMS sürücüsü: {$name}");

        return $this->resolved[$name] ??= $factory();
    }
}
