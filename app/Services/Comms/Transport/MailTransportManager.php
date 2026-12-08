<?php

namespace App\Services\Comms\Transport;

use App\Contracts\Comms\MailTransport;
use Closure;
use InvalidArgumentException;

/**
 * E-posta sürücü kayıt defteri ve yedekli (failover) seçici.
 *
 * Sürücüler `comms.mail.transports` sırasıyla denenir: geçici hatada sıradaki sürücüye geçilir, kalıcı hatada
 * (geçersiz alıcı) geçilmez çünkü başka sürücü de aynı sonucu verir. Üretim dışında gerçek gönderim kapalıysa
 * (`suppress_in_non_production`) yalnız `log` sürücüsü kullanılır.
 */
class MailTransportManager
{
    /** @var array<string, Closure(): MailTransport> */
    private array $factories = [];

    /** @var array<string, MailTransport> */
    private array $resolved = [];

    /** @param  Closure(): MailTransport  $factory */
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

    public function driver(string $name): MailTransport
    {
        $factory = $this->factories[$name] ?? throw new InvalidArgumentException("Kayıtsız e-posta sürücüsü: {$name}");

        return $this->resolved[$name] ??= $factory();
    }

    /** @return list<string> Şu an geçerli deneme sırası */
    public function order(): array
    {
        if (config('comms.mail.suppress_in_non_production') && ! app()->isProduction()) {
            return ['log'];
        }

        return array_values((array) config('comms.mail.transports'));
    }

    public function send(MailEnvelope $envelope): TransportResult
    {
        $failed = [];
        $last = TransportResult::temporaryFailure('none', 'Yapılandırılmış e-posta sürücüsü yok.');

        foreach ($this->order() as $name) {
            $last = $this->driver($name)->send($envelope);

            if ($last->accepted || $last->permanent) {
                return $last->afterFailover($failed);
            }

            $failed[] = $name;
        }

        return $last->afterFailover(array_slice($failed, 0, -1));
    }
}
